# Nepal Form Photo Tool — Project Lock (v1)

## Status

🔒 **IDEA LOCKED — EXECUTION ONLY**

This document defines the scope, rules, and decisions for v1.
No changes without strong justification.

---

## 1. Problem Statement

People filling **Nepal government, exam, and job forms** frequently face issues with:

- Photo size limits (e.g. “photo must be under 2MB”)
- Incorrect dimensions
- Unclear passport photo rules
- Privacy concerns when uploading personal photos

Existing tools are generic, global, and unclear.
This project solves the problem **specifically for Nepal form fillers**.

---

## 2. Target User

**Primary user:**

- Nepal form fillers (government, exams, jobs, admissions)

**User mindset:**

- Time-pressured
- Accuracy-focused
- Wants instant confirmation
- Does NOT want to browse or experiment

---

## 3. Core Value Proposition

> Upload your photo → get a **Nepal-form-ready image** instantly.

Key principles:

- Zero signup
- One primary action
- Clear validation rules
- Privacy by design

---

## 4. Core Features (v1 Only)

### 4.1 Nepal PP Size Photo Validator (PRIMARY)

This is the main tool and traffic driver.

**Validation rules (explicit & public):**

- Photo size: **35mm × 45mm**
- File size: **≤ 2MB**
- Background: Plain white or light-colored
- Face position: Centered, clearly visible
- Format: JPG / JPEG

**Result types:**

- ✅ Valid for Nepal forms
- ❌ Not valid (with exact reasons)

---

### 4.2 Auto-Fix (Crop Only)

If photo is invalid, the system may:

- Crop to correct aspect ratio
- Center the face safely

Restrictions:

- ❌ No aggressive zoom
- ❌ No distortion
- ❌ No silent failure

If auto-fix is unsafe:

- Show “Manual crop required”

---

### 4.3 File Size Reducer (<2MB)

Purpose:

- Convert photos to meet common Nepal government form limits

Behavior:

- Preset target: **Below 2MB**
- Automatic optimization
- Show before/after size

No sliders by default.

---

### 4.4 Simple Photo Edits (Minimal)

Allowed:

- Crop
- Black & White
- Rotate / Flip

Not allowed:

- Filters
- Text
- Stickers
- Enhancements

This is a utility, not an editor.

---

## 5. Privacy & Trust (Non-Negotiable)

Privacy is enforced by behavior, not claims.

Rules:

- Images processed in memory only
- Auto-deleted within **30 seconds**
- Manual “Delete now” option
- Clear privacy message inside upload box

Copy example:

> “Your photo is processed instantly and deleted within 30 seconds. Nothing is stored.”

---

## 6. UX Structure

### 6.1 Homepage

Above the fold:

- Upload box
- Headline:
  > Upload your photo — we’ll make it valid for Nepal forms

Below the fold:

- Links to:
  - PP Size Validator
  - Reduce photo size (<2MB)
  - Simple edits

No tool card grid as the primary interaction.

---

### 6.2 Tool URLs (SEO-focused)

- `/nepal-pp-size-photo`
- `/reduce-photo-size-2mb`
- `/form-photo-editor-nepal`

Each page targets **one intent only**.

---

## 7. Platform Support

- Mobile-first design
- Tailwind CSS
- FilePond for uploads (mobile-optimized)
- Desktop offers enhanced precision

Wording:

> “This tool works best on desktop for precise adjustments.”

Never say “not supported”.

---

## 8. Monetization

- Ads only
- One banner **after result**
- No ads before upload
- No ads blocking download

Trust > revenue.

---

## 9. Explicit Non-Goals (v1)

Do NOT build:

- User accounts
- Upload history
- Bulk uploads
- AI enhancement
- Filters or effects
- Watermarks
- Mobile apps

These are future considerations only.

---

## 10. Legal / Accuracy Disclaimer

Include on tool pages:

> This tool follows commonly used Nepal form photo requirements.  
> Always verify specific form instructions before submission.

---

## 11. Success Criteria

v1 is successful if:

- Users complete task in < 60 seconds
- Validation rules are clearly understood
- Users trust the output without confusion
- Tool is usable without instructions

---

## 12. Next Execution Steps

1. Wireframe (mobile + desktop)
2. UI components list (Tailwind)
3. Backend image processing flow
4. SEO landing page copy
5. Deployment checklist

---

## Final Note

This project wins on:

- Focus
- Clarity
- Local specificity
- Trust

No feature creep.
No generic positioning.
No compromise on simplicity.
