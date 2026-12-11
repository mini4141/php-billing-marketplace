# Stripe-style payment provider mock (test mode only). Build from the repo root.
FROM php:8.3-cli-alpine3.22
WORKDIR /app
COPY deploy/payment-mock/index.php ./
EXPOSE 8070
CMD ["php", "-S", "0.0.0.0:8070", "index.php"]
