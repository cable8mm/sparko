export default function Plans({ plans, isAuthenticated }) {
    return (
        <main className="sparko">
            <header className="sparko-header">
                <a className="sparko-back" href="/">
                    돌아가기
                </a>
                <h1 className="sparko-title">요금제</h1>
                <p className="sparko-lead">공개 요금제 페이지입니다. 패키지 요금제 설정(config/plans.php)을 그대로 표시합니다.</p>
            </header>

            <section className="sparko-section">
                <div className="sparko-plans">
                    {plans.map((plan) => (
                        <article className="sparko-plan" key={plan.id} data-plan-id={plan.id}>
                            <header className="sparko-plan-head">
                                <h3 className="sparko-plan-name">{plan.name}</h3>
                            </header>

                            <p className="sparko-plan-description">{plan.description}</p>

                            <p className="sparko-plan-prices">
                                {plan.prices.map((price) => (
                                    <span className="sparko-price" key={price.interval}>
                                        {price.formatted}
                                        <span className="sparko-price-interval">{price.interval === 'yearly' ? '연간' : '월간'}</span>
                                    </span>
                                ))}
                            </p>

                            {plan.trial_days > 0 && (
                                <p className="sparko-plan-trial">
                                    <span className="sparko-badge">{plan.trial_days}일 무료 체험</span>
                                </p>
                            )}

                            {plan.incentive && <p className="sparko-incentive">{plan.incentive}</p>}

                            <ul className="sparko-features">
                                {plan.features.included.map((feature) => (
                                    <li className="sparko-feature" key={feature}>
                                        <span data-feature-included>{feature}</span>
                                    </li>
                                ))}
                                {plan.features.unavailable.map((feature) => (
                                    <li className="sparko-feature sparko-feature--unavailable" key={feature}>
                                        <span data-feature-unavailable>{feature}</span>
                                    </li>
                                ))}
                            </ul>

                            <p className="sparko-actions">
                                {plan.prices.map((price) => (
                                    <a
                                        className="sparko-button sparko-button--primary"
                                        href={
                                            isAuthenticated
                                                ? `/inertia/checkout/${plan.id}?interval=${price.interval}`
                                                : `/inertia/signup?plan=${plan.id}&interval=${price.interval}`
                                        }
                                        key={price.interval}
                                    >
                                        {price.interval === 'yearly' ? '연간으로 시작하기' : '월간으로 시작하기'}
                                    </a>
                                ))}
                            </p>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}
