import { useForm } from '@inertiajs/react';

export default function Signup({ plan, interval }) {
    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        plan: plan ?? null,
        interval: interval ?? null,
    });

    const submit = (event) => {
        event.preventDefault();
        form.post('/inertia/signup');
    };

    return (
        <main className="sparko">
            <header className="sparko-header">
                <a className="sparko-back" href="/">
                    돌아가기
                </a>
                <h1 className="sparko-title">회원가입</h1>
                <p className="sparko-lead">구매 흐름의 시작점입니다. 가입 방식은 호스트 애플리케이션이 소유합니다.</p>
            </header>

            <section className="sparko-card">
                <form onSubmit={submit}>
                    <div className="sparko-field">
                        <label className="sparko-field-label" htmlFor="name">이름</label>
                        <input
                            className="sparko-input"
                            id="name"
                            type="text"
                            value={form.data.name}
                            onChange={(event) => form.setData('name', event.target.value)}
                            required
                            autoFocus
                        />
                        {form.errors.name && <p className="sparko-status sparko-status--error">{form.errors.name}</p>}
                    </div>

                    <div className="sparko-field">
                        <label className="sparko-field-label" htmlFor="email">이메일</label>
                        <input
                            className="sparko-input"
                            id="email"
                            type="email"
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            required
                        />
                        {form.errors.email && <p className="sparko-status sparko-status--error">{form.errors.email}</p>}
                    </div>

                    <div className="sparko-field">
                        <label className="sparko-field-label" htmlFor="password">비밀번호</label>
                        <input
                            className="sparko-input"
                            id="password"
                            type="password"
                            value={form.data.password}
                            onChange={(event) => form.setData('password', event.target.value)}
                            required
                        />
                        {form.errors.password && <p className="sparko-status sparko-status--error">{form.errors.password}</p>}
                    </div>

                    <div className="sparko-field">
                        <label className="sparko-field-label" htmlFor="password-confirmation">비밀번호 확인</label>
                        <input
                            className="sparko-input"
                            id="password-confirmation"
                            type="password"
                            value={form.data.password_confirmation}
                            onChange={(event) => form.setData('password_confirmation', event.target.value)}
                            required
                        />
                    </div>

                    <p className="sparko-actions">
                        <button className="sparko-button sparko-button--primary" type="submit" disabled={form.processing}>
                            가입하기
                        </button>
                    </p>
                </form>
            </section>
        </main>
    );
}
