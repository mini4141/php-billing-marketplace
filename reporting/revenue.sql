SELECT
    toDate(ts)                 AS day,
    count()                    AS payments,
    round(sum(amount) / 100, 2) AS revenue_eur
FROM reporting.payments
GROUP BY day
ORDER BY day DESC
LIMIT 14
