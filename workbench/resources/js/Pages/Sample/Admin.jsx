export default function Admin({ stats, subscriptions, payments }) {
    return (
        <main className="sparko">
            <header className="sparko-header">
                <a className="sparko-back" href="/">
                    돌아가기
                </a>
                <h1 className="sparko-title">판매자 대시보드</h1>
                <p className="sparko-lead">구독과 결제를 조회 전용으로 보여주는 샘플 화면입니다.</p>
            </header>

            <section className="sparko-card">
                <dl className="sparko-rows">
                    <div className="sparko-row">
                        <dt className="sparko-row-label">활성 구독</dt>
                        <dd className="sparko-row-value">{stats.active_subscriptions}개</dd>
                    </div>
                    <div className="sparko-row">
                        <dt className="sparko-row-label">월 정기 매출 합계</dt>
                        <dd className="sparko-row-value">{stats.monthly_recurring}</dd>
                    </div>
                    <div className="sparko-row">
                        <dt className="sparko-row-label">완료된 결제</dt>
                        <dd className="sparko-row-value">{stats.paid_payments}건</dd>
                    </div>
                    <div className="sparko-row">
                        <dt className="sparko-row-label">총 결제 금액</dt>
                        <dd className="sparko-row-value">{stats.paid_total}</dd>
                    </div>
                </dl>
            </section>

            <section className="sparko-card">
                <h2 className="sparko-section-title">최근 구독</h2>
                {subscriptions.length === 0 ? (
                    <p className="sparko-empty-text">구독 기록이 없습니다.</p>
                ) : (
                    <table className="sparko-table">
                        <thead>
                            <tr>
                                <th>청구 주체</th>
                                <th>요금제</th>
                                <th>상태</th>
                                <th>갱신 금액</th>
                                <th>다음 결제일</th>
                            </tr>
                        </thead>
                        <tbody>
                            {subscriptions.map((subscription) => (
                                <tr key={subscription.id}>
                                    <td>{subscription.billable}</td>
                                    <td>{subscription.plan_id}</td>
                                    <td>{subscription.status}</td>
                                    <td>{subscription.renewal_amount}</td>
                                    <td>{subscription.next_charge_at}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </section>

            <section className="sparko-card">
                <h2 className="sparko-section-title">최근 결제</h2>
                {payments.length === 0 ? (
                    <p className="sparko-empty-text">결제 기록이 없습니다.</p>
                ) : (
                    <table className="sparko-table">
                        <thead>
                            <tr>
                                <th>주문명</th>
                                <th>금액</th>
                                <th>상태</th>
                                <th>결제일</th>
                            </tr>
                        </thead>
                        <tbody>
                            {payments.map((payment) => (
                                <tr key={payment.id}>
                                    <td>{payment.order_name}</td>
                                    <td>{payment.amount}</td>
                                    <td>{payment.status}</td>
                                    <td>{payment.paid_at}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </section>
        </main>
    );
}
