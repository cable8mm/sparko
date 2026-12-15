import React from 'react';
import { createRoot } from 'react-dom/client';
import PortOne from '@portone/browser-sdk/v2';
import '../css/portal.css';

const mount = document.getElementById('sparko-portal');

if (mount) {
    createRoot(mount).render(<div data-sparko-portal />);
}

// The portal action endpoints answer JSON. Intercept their forms so a
// manual test reloads the portal with the new state instead of landing on
// a raw JSON page; without JavaScript the forms still submit normally.
const portalActions = document.querySelectorAll(
    'form[action*="/subscription/cancel"], form[action*="/subscription/resume"], form[action*="/subscription/plan"], form[action*="/subscription"], form[action*="/discount"]',
);

portalActions.forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        let status = form.parentElement?.querySelector('[data-sparko-action-status]');

        if (!status) {
            status = document.createElement('p');
            status.dataset.sparkoActionStatus = '';
            status.setAttribute('role', 'status');
            status.className = 'sparko-status';
            form.after(status);
        }

        if (button) {
            button.disabled = true;
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
                credentials: 'same-origin',
            });

            if (!response.ok) {
                const payload = await response.json().catch(() => null);
                const errors = payload?.errors ? Object.values(payload.errors).flat() : [];
                throw new Error(errors[0] ?? payload?.message ?? '요청을 처리하지 못했습니다.');
            }

            window.location.reload();
        } catch (error) {
            status.textContent = error instanceof Error ? error.message : '요청을 처리하지 못했습니다.';
            status.className = 'sparko-status sparko-status--error';

            if (button) {
                button.disabled = false;
            }
        }
    });
});

const paymentMethod = document.getElementById('sparko-payment-method');

if (paymentMethod) {
    const status = paymentMethod.querySelector('[data-payment-method-status]');
    const buttons = [...paymentMethod.querySelectorAll('button')];
    const enabledButtons = buttons.filter((button) => !button.disabled);
    let issuing = false;

    const setStatus = (text, kind) => {
        if (!status) {
            return;
        }
        status.textContent = text;
        status.className = kind ? `sparko-status sparko-status--${kind}` : 'sparko-status';
    };

    const setButtonsDisabled = (disabled) => {
        enabledButtons.forEach((button) => {
            button.disabled = disabled;
        });
    };

    // A redirect return that never completed must not leave the buttons disabled.
    window.addEventListener('pageshow', () => {
        if (issuing) {
            issuing = false;
            setButtonsDisabled(false);
        }
    });

    const startIssuance = async (purpose) => {
        issuing = true;
        setStatus('카드 등록을 진행합니다.', null);
        setButtonsDisabled(true);

        try {
            const response = await fetch(paymentMethod.dataset.prepareUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': paymentMethod.dataset.csrfToken,
                },
                body: JSON.stringify({ purpose }),
            });

            if (!response.ok) {
                throw new Error(`Billing-key request failed with HTTP ${response.status}.`);
            }

            const parameters = await response.json();
            const result = await PortOne.requestIssueBillingKey(parameters);

            if (result && result.code) {
                throw new Error('Billing-key issuance failed.');
            }

            // The redirect flow leaves this page; reaching here means it did not start.
            throw new Error('Billing-key issuance did not start.');
        } catch {
            issuing = false;
            setStatus('카드 등록이 완료되지 않았습니다.', 'error');
            setButtonsDisabled(false);
        }
    };

    paymentMethod.querySelector('[data-register-payment-method]')?.addEventListener('click', () => {
        void startIssuance('enroll');
    });

    paymentMethod.querySelector('[data-replace-payment-method]')?.addEventListener('click', () => {
        void startIssuance('replace');
    });

    paymentMethod.querySelector('[data-remove-payment-method]')?.addEventListener('click', async (event) => {
        setStatus('', null);
        setButtonsDisabled(true);

        try {
            const response = await fetch(paymentMethod.dataset.removeUrl, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': paymentMethod.dataset.csrfToken,
                },
                body: JSON.stringify({ issue_id: event.currentTarget.dataset.issueId }),
            });

            if (!response.ok) {
                throw new Error(`Billing-key removal failed with HTTP ${response.status}.`);
            }

            window.location.reload();
        } catch {
            setStatus('이 카드는 현재 구독에서 사용 중이라 제거할 수 없습니다.', 'error');
            setButtonsDisabled(false);
        }
    });
}
