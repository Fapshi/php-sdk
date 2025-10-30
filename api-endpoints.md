# Fapshi Payment API Endpoints

This document lists and describes the Fapshi Payment API endpoints for client SDKs.

Sandbox Base URL: https://sandbox.fapshi.com
Live Base URL: https://live.fapshi.com
Auth headers: apiuser, apikey

---

## POST /initiate-pay — Generate a Payment Link
Create a payment link where users complete payment on a Fapshi-hosted page.

Request (JSON):
- amount (integer, required, min 100)
- email (string, email, optional)
- redirectUrl (string, uri, optional)
- userId (string, optional, ^[a-zA-Z0-9\-_]{1,100}$)
- externalId (string, optional, ^[a-zA-Z0-9\-_]{1,100}$)
- message (string, optional)

Responses:
- 200: { message, link (uri), transId, dateInitiated (date) }
- 4XX: { message }

---

## POST /direct-pay — Initiate a Direct Payment Request
Send a payment request directly to a user's mobile device.

Request (JSON):
- amount (integer, required, min 100)
- phone (string, required)
- medium (string, optional, "mobile money" | "orange money")
- name (string, optional)
- email (string, email, optional)
- userId (string, optional, ^[a-zA-Z0-9\-_]{1,100}$)
- externalId (string, optional, ^[a-zA-Z0-9\-_]{1,100}$)
- message (string, optional)

Responses:
- 200: { message, transId, dateInitiated (date) }
- 4XX: { message }

---

## GET /payment-status/{transId} — Get Transaction Status
Retrieve the status of a payment by transaction ID.

Path params:
- transId (string, required)

Responses:
- 200: Transaction[]
- 4XX: { message }

Transaction fields (subset): transId, status (CREATED|PENDING|SUCCESSFUL|FAILED|EXPIRED), medium ("mobile money"|"orange money"), serviceName, amount, revenue, payerName, email, redirectUrl, externalId, userId, webhook, financialTransId, dateInitiated, dateConfirmed.

---

## POST /expire-pay — Expire a Payment Transaction
Invalidate a payment link to prevent further payments.

Request (JSON):
- transId (string, required)

Responses:
- 200: { transId, status: "EXPIRED", ... }
- 400: { message }

---

## GET /transaction/{userId} — Get Transactions by User ID
Retrieve all transactions associated with a user ID.

Path params:
- userId (string, required, ^[a-zA-Z0-9\-_]{1,100}$)

Responses:
- 200: Transaction[]
- 4XX: { message }

---

## GET /search — Search Transactions
Search transactions by filters.

Query params:
- status (created|successful|failed|expired)
- medium ("mobile money"|"orange money")
- start (date YYYY-MM-DD)
- end (date YYYY-MM-DD)
- amt (integer)
- limit (integer, 1..100, default 10)
- sort (asc|desc, default desc)

Responses:
- 200: Transaction[]
- 4XX: { message }

---

## GET /balance — Get Service Balance
Return the current service balance.

Responses:
- 200: { service, balance, currency }

---

## POST /payout — Make a Payout
Send money to a user’s mobile money, orange money or fapshi account.

Conditional requirements:
- If medium is not specified: amount and phone are required.
- If medium = "fapshi": amount and email are required.

Request (JSON):
- amount (integer, required, min 100)
- phone (string, conditional)
- medium (string, optional, "mobile money" | "orange money" | "fapshi")
- name (string, optional)
- email (string, email, conditional)
- userId (string, optional, ^[a-zA-Z0-9\-_]{1,100}$)
- externalId (string, optional, ^[a-zA-Z0-9\-_]{1,100}$)
- message (string, optional)

Responses:
- 200: { message, transId, dateInitiated (date) }
- 4XX: { message }

Sandbox behavior (when medium = "fapshi"):
- Success emails: test.success@fapshi.com, messi.champion@fapshi.com
- Failure emails: test.failed@fapshi.com, penaldo.test@fapshi.com
- Other emails: status is stochastic (random)

---

## Webhooks

### POST /webhook/payment-status — Payment Status Update
Notify your application when a payment status changes.

Responses:
- 200: Transaction[]
- 4XX: { message }

---

## Errors
- Error: { message }

## Security
- Headers: apiuser, apikey
