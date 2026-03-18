# Mini Hotel Reservation System — Test Task

## Overview

Build a small REST API or CLI that simulates a simplified hotel booking flow.

## Prerequisites

- PHP >= 8.2
- Composer

## Running the Project

```bash
composer install
```

```bash
composer run dev
```

> If you run into any issues, reach out and I can spin up a Docker container instead.

## API Endpoints


| Method | Endpoint                                 | Description              |
| ------ | ---------------------------------------- | ------------------------ |
| GET    | `/api/reservations`                      | List all reservations    |
| POST   | `/api/reservations`                      | Create a reservation     |
| GET    | `/api/reservations/{reservation}`        | Get a single reservation |
| PATCH  | `/api/reservations/{reservation}/cancel` | Cancel a reservation     |


## How to test?

While the `composer run dev` is running run  


`php artisan test tests/Feature/Api/ReservationApiTest.php` 

## Requirements

### Data Model

**Room**

- `id` — unique identifier
- `number` — room number (e.g. "101")
- `type` — `single` | `double` | `suite`
- `pricePerNight` — base price
- `isAvailable` — boolean

**Reservation**

- `id` — unique identifier
- `roomId`
- `guestName`
- `checkIn` — date (ISO 8601, e.g. `2026-04-01`)
- `checkOut` — date (ISO 8601, e.g. `2026-04-05`)
- `status` — `active` | `cancelled`
- `totalCost` — calculated at booking time

---

### Endpoints (or CLI commands)

#### Create a reservation

- Input: `roomId`, `guestName`, `checkIn`, `checkOut`
- Validate:
  - Up to you what to validate and how
- Pricing rules:
  - Base: `pricePerNight × nights`
  - 7+ nights: apply 10% discount
  - Suite type: apply 15% surcharge
  - Rules may combine
- Response: full reservation summary including breakdown

#### Cancel a reservation

- Input: `reservationId`
- Validate: reservation exists and is active
  - Up to you what to validate and how
- Mark as `cancelled`

#### List reservations

- Return all reservations
- Optional filter: by `roomId` or `status`

#### Get a reservation by ID

- Return a single reservation by ID

---

### Seed Data

Pre-populate at least 5 rooms of mixed types so the API is usable without setup.

---

## Constraints

- **No database required** — in-memory storage is perfectly fine
- **No authentication**
- **No persistence between restarts**
- **No frontend**
- PHP, any framework, or no framework

---

## Deliverable

A Git repository containing:

- Working implementation
- This README updated with:
  - How to install and run
  - How to run tests (if any)
  - A **Decisions & Tradeoffs** section (see below)

---

## Decisions & Tradeoffs

### What structure or architecture did you choose and why?

I chose Laravel because it is the framework I am most comfortable with, which allowed me to focus on delivering a solid solution instead of spending time on setup decisions. I moved the business logic into a dedicated `ReservationService` to keep controllers thin and maintainable, while also making the logic reusable for future interfaces such as CLI commands. I also kept request validation in dedicated FormRequest classes so controller actions stay focused on orchestration.

### What would you do differently with more time?

With more time, I would expand the solution to support both API and CLI workflows more completely.

### What did you intentionally leave out and why?

I considered implementing room-related API endpoints, but since they were not explicitly required in the documentation, I left them out in order to keep the solution focused on the requested scope.

### If the checkout date is the same as the check-in date, should the booking be allowed?

I chose to allow it based on my interpretation of the requirement, although in a production system I would clarify whether same-day check-in/check-out is intended to represent a zero-night booking or a supported day-use reservation.

### How did you approach idempotency?

I generally prefer idempotent behavior where it improves developer and user experience. I debated whether repeated `POST` and `PATCH` requests should return errors, but ultimately decided to make the `store` and `cancel` operations idempotent. As a result, creating an already existing reservation or cancelling an already cancelled reservation returns the same successful outcome rather than an error.

### What about error responses?

During testing with Insomnia and Postman, I found that JSON error responses were not always returned consistently, even with the `Accept: application/json` header. To address that, I configured the application globally in `bootstrap/app.php` to always return JSON responses.

### How did you handle pricing when both a discount and a surcharge apply?

I decided to calculate both the discount and surcharge from the base price. That approach felt more consistent and easier to reason about than applying one adjustment on top of the already adjusted amount.

---

## Evaluation Notes

There is no single correct solution. The Decisions & Tradeoffs section
carries significant weight — it tells us more about how you think than
the code itself.