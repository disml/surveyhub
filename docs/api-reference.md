# SurveyHub – API Reference

## Endpoints

### GET /api/search.php
Search surveys by keyword.

**Query params:**
- `q` (string) — search term

**Response:**
```json
{ "results": [ { "survey_id": 1, "title": "...", "description": "..." } ] }
```

### POST /api/paypal_create_order.php
Initiates a PayPal order.

**Body (JSON):**
```json
{ "plan": "premium_month" }
```

**Response:**
```json
{ "id": "paypal_order_id", "status": "CREATED" }
```

### POST /api/paypal_capture_order.php
Captures a completed PayPal order.

**Body (JSON):**
```json
{ "orderID": "paypal_order_id" }
```

**Response:**
```json
{ "status": "COMPLETED", "plan": "premium_month" }
```
