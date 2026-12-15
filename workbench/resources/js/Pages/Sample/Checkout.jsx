import { useForm } from '@inertiajs/react';

export default function Checkout({ plan, interval, amount, hasPaymentMethod, requireTerms, paymentMethodUrl }) {
    const form = useForm({
        plan_id: plan.id,
        interval,
        terms_accepted: false,
        promotion_code: '',
        seat_quantity: 1,
    });

    const submit = (event) => {
        event.preventDefault();
        form.post('/inertia/checkout');
    };

    return (
        <main className="sparko">
            <header className="sparko-header">
                <a className="sparko-back" href="/inertia/plans">
                    돌아가기
                </a>
                <h1 className="sparko-title">주문 확인</h1>
                <p className="sparko-lead">선택한 요금제를 확인하고 구독을 시작합니다.</p>
            </header>

            <section className="sparko-card">
                <dl className="sparko-rows">
                    <div className="sparko-row">
                        <dt className="sparko-row-label">요금제</dt>
                        <dd className="sparko-row-value">{plan.name}</dd>
                    </div>
                    <div className="sparko-row">
                        <dt className="sparko-row-label">결제 주기</dt>
                        <dd className="sparko-row-value">{interval === 'yearly' ? '연간' : '월간'}</dd>
                    </div>
                    <div className="sparko-row">
                        <dt className="sparko-row-label">금액</dt>
                        <dd className="sparko-row-value">{amount}</dd>
                    </div>
                    <div className="sparko-row">
                        <dt className="sparko-row-label">결제 수단</dt>
                        <dd className="sparko-row-value">
                            {hasPaymentMethod ? (
                                '등록됨'
                            ) : (
                                <a className="sparko-link" href={paymentMethodUrl}>
                                    결제 수단 등록하기
                                </a>
                            )}
                        </dd>
                    </div>
                </dl>

                <form onSubmit={submit}>
                    {plan.seat_pricing?.enabled && (
                        <div className="sparko-field">
                            <label className="sparko-field-label" htmlFor="seat-quantity">좌석 수</label>
                            <input
                                className="sparko-input"
                                id="seat-quantity"
                                type="number"
                                min="1"
                                value={form.data.seat_quantity}
                                onChange={(event) => form.setData('seat_quantity', Number(event.target.value))}
                                required
                            />
                            {form.errors.seat_quantity && <p className="sparko-status sparko-status--error">{form.errors.seat_quantity}</p>}
                        </div>
                    )}

                    <div className="sparko-field">
                        <label className="sparko-field-label" htmlFor="promotion-code">쿠폰 코드 (선택)</label>
                        <input
                            className="sparko-input"
                            id="promotion-code"
                            type="text"
                            value={form.data.promotion_code}
                            onChange={(event) => form.setData('promotion_code', event.target.value)}
                            autoComplete="off"
                        />
                        {form.errors.promotion_code && <p className="sparko-status sparko-status--error">{form.errors.promotion_code}</p>}
                    </div>

                    {requireTerms && (
                        <div className="sparko-field">
                            <label>
                                <input
                                    type="checkbox"
                                    checked={form.data.terms_accepted}
                                    onChange={(event) => form.setData('terms_accepted', event.target.checked)}
                                />{' '}
                                이용약관에 동의합니다.
                            </label>
                            {form.errors.terms_accepted && <p className="sparko-status sparko-status--error">{form.errors.terms_accepted}</p>}
                        </div>
                    )}

                    <p className="sparko-actions">
                        <button className="sparko-button sparko-button--primary" type="submit" disabled={form.processing}>
                            구독 시작하기
                        </button>
                    </p>
                </form>
            </section>
        </main>
    );
}
