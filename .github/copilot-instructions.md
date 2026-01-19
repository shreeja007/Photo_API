# Nepal Form Photo Tool — Copilot / Developer Instructions

⚠️ **IMPORTANT**
This file contains developer guidance only.  
The authoritative specifications are:

- `Ultimate_Vision.md`
- The finalized Opus execution prompt

If any conflict exists, those documents override this file.

---

## Project Overview

Laravel 12 API for processing Nepal passport/form photos.

Primary goals:

- Enforce official requirements (35mm × 45mm, aspect ratio 7:9, ≤2MB output)
- Privacy-first handling with strict auto-deletion
- Anonymous usage (no accounts, no history)

Images are processed using **temporary local storage only** and are deleted automatically based on strict retention rules.

---

## Architecture

### Service Layer Pattern

All business logic must live in `app/Services/` to keep controllers thin.

- **ImageValidationService**
    - Validates upload size, MIME type, dimensions, megapixels
    - Enforces 7:9 aspect ratio rules
    - Uses `getimagesize()` for pre-validation (before decoding)

- **ImageProcessingService**
    - Uses **Intervention Image v3 (GD driver)**
    - Handles crop, rotate, flip, grayscale, and size reduction
    - Explicit EXIF orientation handling for JPEG when requested
    - Output encoding rules (JPEG/PNG/WebP)

- **TempFileService**
    - Token-based temporary storage in `storage/app/tmp/`
    - Manages session TTL, expiry, and deletion scheduling
    - No permanent storage or history

---

## API Structure (v1)

POST /api/v1/validate
POST /api/v1/autofix
POST /api/v1/reduce
POST /api/v1/edit
GET /api/v1/file/{token}
DELETE /api/v1/file/{token}
GET /api/v1/status/{token}

### Key Behaviors

- All API responses are JSON.
- All API routes are **never cached**.
- Tokens expire automatically based on retention rules.

---

## Response Schema (Consistent Across API)

```json
{
    "success": true,
    "data": {},
    "errors": [],
    "meta": {}
}
```
