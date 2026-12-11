CREATE DATABASE IF NOT EXISTS reporting;

CREATE TABLE IF NOT EXISTS reporting.payments
(
    ts         DateTime,
    invoice_id UInt64,
    booking_id UInt64,
    amount     UInt64 COMMENT 'cents',
    currency   LowCardinality(String),
    payment_id String
)
ENGINE = ReplacingMergeTree
ORDER BY (toDate(ts), payment_id);
