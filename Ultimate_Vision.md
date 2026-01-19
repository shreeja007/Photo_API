# Nepal Form Photo Tool — Project Lock (v1.2)

## Status

🔒 **IDEA LOCKED — EXECUTION ONLY**

This document defines the scope, rules, and decisions for v1.2.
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

## 4. Core Features (v1.2 Only)

### 4.1 Nepal PP Size Photo Validator (PRIMARY)

This is the main tool and traffic driver.

**Validation rules (explicit & public):**

- Photo size: **35mm × 45mm** (aspect ratio 7:9)
- Upload size: **≤ 20MB**
- Output target: **≤ 2MB**
- Max image size: **≤ 30 megapixels**
- Background: Plain white or light-colored
- Face position: Centered, clearly visible
- Accepted formats: JPG / JPEG / PNG / WebP  
  (GIF allowed only without transformation)

**Result types:**

- ✅ Valid for Nepal forms
- ❌ Not valid (with exact reasons)

---

### 4.2 Auto-Fix (Crop Only)

If photo is invalid, the system may:

- Crop to correct aspect ratio
- Center the subject safely (no face-detection ML)

Restrictions:

- ❌ No aggressive zoom
- ❌ No distortion
- ❌ No silent failure

If auto-fix is unsafe:

- Show “Manual crop required”

---

### 4.3 File Size Reducer (Target <2MB)

Purpose:

- Convert photos to meet common Nepal government form limits

Behavior:

- Target output: **Below 2MB**
- Automatic optimization
- Show before/after size
- Fail clearly if quality would degrade excessively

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
- AI-based modifications

This is a utility, not an editor.

---

## 5. Privacy & Trust (Non-Negotiable)

Privacy is enforced by **behavior**, not claims.

Rules:

- Images are processed using **temporary local storage only**
- Files are deleted **30 seconds after processing completes**
- Optional “Continue editing” session:
    - Extends availability while the user is actively editing
    - Session expires automatically after inactivity
- Manual “Delete now” option always available
- No permanent storage
- No user accounts
- No upload history

Copy example (allowed wording):

> “Your photo is processed instantly and deleted automatically.  
> You can also delete it yourself at any time.”

Do NOT claim “in-memory only” processing.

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

No tool grid as the primary interaction.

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
- FilePond or equivalent mobile-friendly uploader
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

## 9. Explicit Non-Goals (v1.x)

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

v1.2 is successful if:

- Users complete task in < 60 seconds
- Large phone photos (up to 20MB) are accepted safely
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
