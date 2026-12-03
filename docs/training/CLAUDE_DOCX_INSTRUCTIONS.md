# Instructions for Claude — Build the Villa Salud Training DOCX

> **Who this file is for:** Claude (or any document-production assistant) that will convert the Markdown training package into polished Microsoft Word (`.docx`) files.
>
> **Read this entire file before generating anything.** The source Markdown is the content authority. Do not shorten, merge, or omit pages. Your job is formatting, layout, and document production — not rewriting the process.

---

## 0. Copy-paste prompt (optional shortcut)

If you are giving this task to Claude in a chat, paste the prompt below together with the two Markdown source files, or point Claude at this repository.

```text
You are the document-production assistant for Villa Salud Catering.

Read these files in full before doing anything:
1. docs/training/TRAINING_MANUAL.md
2. docs/training/SYSTEM_FLOW.md
3. docs/training/CLAUDE_DOCX_INSTRUCTIONS.md

Then produce:
1. docs/training/output/Villa_Salud_Training_Manual_v1.0.docx
2. docs/training/output/Villa_Salud_System_Flow_v1.0.docx

Follow CLAUDE_DOCX_INSTRUCTIONS.md exactly for page setup, fonts, colors,
headers/footers, tables, callouts, code blocks, screenshot placeholders,
page breaks, TOC, validation, and sign-off page.

Do not omit any page ID. The manual must include P-01 through P-11 (including
P-03A), A-01 through A-21, F-01 through F-12, and Appendices A through E.
The flow document is the shorter standalone guide and does not need every page.

Do not invent features, do not use real customer data, and do not fabricate
screenshots. Keep all status names exactly as written. Preserve Appendix E
(current limitations).

After building, validate the DOCX files and report:
- output paths,
- page counts,
- any [TO CONFIRM] items or placeholders,
- the validation checklist result.
```

---

## 1. Objective

Produce **two Word documents** from the Markdown sources in this folder:

| Output | Source | Purpose |
|---|---|---|
| `docs/training/output/Villa_Salud_Training_Manual_v1.0.docx` | `docs/training/TRAINING_MANUAL.md` | The complete page-by-page training manual for patrons, admin staff, and client reviewers. |
| `docs/training/output/Villa_Salud_System_Flow_v1.0.docx` | `docs/training/SYSTEM_FLOW.md` | A short standalone flow guide for meetings and quick reference. |

Optional but recommended:

| Output | How |
|---|---|
| `docs/training/output/Villa_Salud_Training_Manual_v1.0.pdf` | Convert the manual DOCX to PDF with LibreOffice (`soffice --headless --convert-to pdf`). |
| `docs/training/output/Villa_Salud_System_Flow_v1.0.pdf` | Same conversion for the flow guide. |

Do **not** create a third document unless the user asks. Do **not** replace the Markdown files.

---

## 2. Non-negotiable content rules

1. **Include every page section.** The manual must contain all of these page IDs:
   - Patron/public: `P-01` through `P-11`, including `P-03A` (waitlist).
   - Admin: `A-01` through `A-21`.
   - Flow: `F-01` through `F-12`.
   - Appendices: A (page coverage), B (demo script), C (troubleshooting), D (glossary), E (facilitator notes and current limitations).
2. **Do not invent features.** If the Markdown does not state a behavior, do not add it.
3. **Do not include real customer data, real credentials, or real receipts.** Use only the text in the source.
4. **Preserve exact status names:** `Pending`, `In Progress`, `Completed`, `Cancelled`, `active`, `completed`, `cancelled`, `Inquiry`, `Confirmed`, `Pencil Booked`, `Booked`, `Refunded`, `Reservation removed`, `waiting`, `notified`, `claimed`, `expired`, `pending`, `approved`, `rejected`, `refunded`, `denied`. Payment-based reservation stages are written **Pencil Booked** (a down/partial payment was approved) and **Booked** (the approved payments cover the agreed total); do not use "Partially Paid" or "Paid" as stage names.
5. **Preserve the critical wording note** in `F-03`:
   > Inquiry status **Completed** means "confirmed/converted into a reservation," not "the event is done." Reservation status **completed** means the event is done.
6. **Preserve Appendix E** (current limitations). It prevents the facilitator from promising behavior the build does not support.
7. **Keep the page IDs visible** in headings and cross-references. They are used in the coverage checklist and demo script.
8. **Do not convert checklists into prose.** Keep `[ ]` checkboxes as visible checkboxes.
9. **Do not convert text flow diagrams into paragraphs.** Keep the line breaks and arrows; use a monospaced block.
10. **No lorem ipsum, no placeholder marketing copy, no fabricated screenshots.**

---

## 3. Document design specification

### 3.1 Page setup

| Setting | Value |
|---|---|
| Paper size | A4 (210 × 297 mm) |
| Orientation | Portrait |
| Top margin | 2.0 cm |
| Bottom margin | 2.0 cm |
| Left margin | 2.2 cm |
| Right margin | 2.0 cm |
| Header distance | 1.0 cm |
| Footer distance | 1.0 cm |
| Gutter | 0 cm |

### 3.2 Typography

| Element | Font | Size | Color |
|---|---|---|---|
| Body | Calibri | 10.5 pt | `#1F2937` (near-black) |
| Body line spacing | — | 1.15 | — |
| Space after body paragraph | — | 6 pt | — |
| H1 (Part) | Calibri Light | 22 pt, bold | `#1B5E20` (deep green) |
| H2 (page section, `P-xx` / `A-xx`) | Calibri Light | 16 pt, bold | `#2E7D32` (green) |
| H3 (Purpose, Step-by-step, etc.) | Calibri | 12 pt, bold | `#0A5E2F` (dark green) |
| H4 | Calibri | 11 pt, bold italic | `#374151` |
| Table header | Calibri | 9.5 pt, bold | White `#FFFFFF` on `#1B5E20` |
| Table body | Calibri | 9.5 pt | `#1F2937` |
| Code / flow block | Consolas | 8.5–9 pt | `#111827` on `#F3F4F6` |
| Caption | Calibri | 9 pt, italic | `#4B5563` |
| Footer / header | Calibri | 8.5 pt | `#6B7280` |
| Callout label | Calibri | 9 pt, bold, uppercase | Varies by callout |

> If Calibri Light is unavailable, use Calibri. Do not use Comic Sans, Papyrus, or decorative fonts.

### 3.3 Color palette

| Role | Hex |
|---|---|
| Primary green | `#1B5E20` |
| Secondary green | `#2E7D32` |
| Accent green | `#0A5E2F` |
| Light green fill | `#E8F5E9` |
| Table alternate row | `#F3F8F2` |
| Table border | `#D7DFD5` |
| Warning fill | `#FFF7E6` |
| Warning border | `#D97706` |
| Note fill | `#EFF6FF` |
| Note border | `#2563EB` |
| Tip fill | `#ECFDF5` |
| Tip border | `#059669` |
| Code fill | `#F3F4F6` |
| Muted text | `#6B7280` |
| Danger fill | `#FEF2F2` |
| Danger border | `#DC2626` |

### 3.4 Headers and footers

**Header (all pages except the cover):**

- Left: `Villa Salud Catering — Booking and Reservation System`
- Right: `Training Manual · v1.0`
- Bottom border: thin `#D7DFD5` line.
- Do not show the header on the cover page.

**Footer (all pages except the cover):**

- Left: `Internal training document`
- Center: `Page X of Y`
- Right: `2 December 2026`
- Use a thin `#D7DFD5` top border.

**Cover page:** no header, no footer.

**Section breaks:** use a new section for the cover, then a new section for the body so the cover has no header/footer and the body starts page numbering at 1.

### 3.5 Cover page

Create a clean, formal cover:

```text
[Small logo placeholder / no logo if unavailable]

VILLA SALUD CATERING
Booking and Reservation System

TRAINING MANUAL

Patron Portal · Admin Console · System Flow

Version 1.0
2 December 2026

Prepared for:
Villa Salud Catering staff and client-acceptance reviewers

Classification:
Internal training document

[Optional: a thin green rule and a small "Villa Salud" wordmark]
```

Use a dark green band or a thin gold/green rule for a professional look. Do not use stock photos unless the user provides them. A simple typographic cover is preferred.

### 3.6 Document control and revision history

Place these after the cover, before the table of contents:

**Document control table**

| Field | Value |
|---|---|
| Document title | Villa Salud Catering — Booking and Reservation System Training Manual |
| Version | 1.0 |
| Date | 2 December 2026 |
| Prepared for | Villa Salud Catering staff, administrators, and client-acceptance reviewers |
| System scope | Every page in the public/patron portal and the admin console |
| Source of truth | The running website and the routes/controllers in this repository |
| Classification | Internal training document |
| Owner | Villa Salud Catering — IT/Admin section |
| Review cycle | Update after any major page, permission, or status change |

**Revision history**

| Version | Date | Author | Change |
|---|---|---|---|
| 1.0 | 2 December 2026 | Training documentation team | Initial release covering all patron and admin pages, system flow, and appendices. |

### 3.7 Table of contents

- Insert an **automatic Word table of contents** after the document control pages.
- Use heading levels 1–3.
- Set the TOC to show page numbers.
- Add a note: "Right-click the table of contents and select **Update Field** after opening the document, or press F9."
- In `python-docx`, a true automatic TOC field is possible; if the library cannot generate it reliably, insert a TOC field and a manual fallback list. Prefer the field.

### 3.8 Page breaks

- Page break before each **Part** (`PART 0`, `PART I`, `PART II`, `PART III`, `APPENDICES`).
- Page break before each **page reference section** (`P-01`, `P-02`, … `A-21`) so each page can be printed as a standalone handout.
- Do **not** page-break before every H3. Let the subsections flow.
- Keep headings with the next paragraph (`keep_with_next = True`) so a heading is not stranded at the bottom of a page.
- Keep table rows from splitting across pages (`cantSplit`), and repeat table header rows on page breaks.

### 3.9 Tables

- Every Markdown table becomes a real Word table.
- Header row: dark green fill, white bold text.
- Body rows: alternate white / `#F3F8F2`.
- Borders: 0.5 pt `#D7DFD5`.
- Cell padding: 4–6 pt.
- Header row repeats on each page.
- Do not let a row split across pages.
- If a table is wider than the page, reduce font to 8.5 pt before considering landscape. Only use landscape for exceptionally wide tables, and switch back to portrait afterwards.
- Add a caption above or below each table: `Table N — <short description>`.
- Inline code (for example, permission slugs) uses Consolas 8.5 pt.

### 3.10 Callout boxes

The Markdown uses blockquotes for **Note**, **Warning**, **Tip**, and **Important**. Convert each to a single-cell table with:

| Callout | Fill | Left border | Label |
|---|---|---|---|
| **Note** | `#EFF6FF` | 3 pt `#2563EB` | `NOTE` |
| **Warning** | `#FFF7E6` | 3 pt `#D97706` | `WARNING` |
| **Tip** | `#ECFDF5` | 3 pt `#059669` | `TIP` |
| **Important** | `#FEF2F2` | 3 pt `#DC2626` | `IMPORTANT` |

Label in bold uppercase, body text 9.5–10 pt. Do not use a colored background for ordinary body text.

### 3.11 Code and flow blocks

- Use Consolas 8.5–9 pt.
- Use a light gray fill `#F3F4F6` with a thin `#D1D5DB` border.
- Preserve every line break and leading space.
- Do not wrap long lines; if a line is too long for the page, reduce the font to 8 pt rather than breaking the meaning.
- Do not apply smart quotes or autocorrect inside code blocks.
- For flow diagrams, use ASCII arrows (`->`, `->>`) or Unicode arrows (`→`) consistently. The source uses both; preserve the source's style within each block.
- Do not convert a flow block to a bulleted list.

### 3.12 Checkboxes

- Keep the `[ ]` checkboxes visible.
- Render them as `☐` (U+2610) in a table cell, using a font that supports the glyph (Calibri usually does; fall back to Segoe UI Symbol).
- In the page coverage checklist, the first column should be a narrow checkbox column.
- Do not turn a checklist into a paragraph.

### 3.13 Screenshot placeholders

The source Markdown does not contain screenshots. Do **not** fabricate them. Instead, insert a placeholder after the **What you see** table (or after the first descriptive table) in each page section:

```text
[[SCREENSHOT: P-03 — Make Reservation — suggested capture: calendar with one available date selected, form visible, consent checkbox unticked]]
```

Format the placeholder as a light gray single-cell table:

- Fill: `#F9FAFB`
- Border: 1 pt dashed `#9CA3AF`
- Text: italic, 9 pt, `#6B7280`
- Caption below: `Figure N — Suggested screenshot for <page name>. Replace this placeholder with the actual screen capture.`

Use one placeholder per page section, not for every subsection. The team can replace them later. If the user provides screenshots, use them instead and remove the placeholder for that page.

### 3.14 Page-by-page section layout

For each `P-xx` or `A-xx` section, use this order:

1. `H2` — page ID and page name (for example, `P-03 · Make Reservation (/mreserve)`).
2. A small **At a glance** table (optional, if the source has the facts):
   - URL
   - Who can use it
   - Required access / permission
   - Menu path
3. `H3 Purpose`
4. `H3 Who can use it` (or `Required access`)
5. `H3 What you see` — table
6. Screenshot placeholder
7. `H3 Step-by-step`
8. `H3 What you should see after`
9. `H3 Notes and common questions`
10. A thin horizontal rule before the next page section.

If a source section uses slightly different headings (for example, "The calendar legend"), keep the source headings rather than forcing every page into the same template. Consistency matters, but accuracy matters more.

### 3.15 Appendix layout

- Appendix A (page coverage checklist) should be landscape **only if** the table is too wide; otherwise keep portrait with a 9 pt table font.
- Appendix B (demo script) should have a clear "Before the meeting" checklist, the demo sequence table, and the "After the demo" checklist.
- Appendix C (troubleshooting) uses two separate tables: patron issues and admin issues.
- Appendix D (glossary) is a two-column table.
- Appendix E (facilitator notes) is a numbered list; keep each number and bold lead-in.

### 3.16 Sign-off page

Add a final page after Appendix E:

```text
DOCUMENT ACCEPTANCE

This training manual was reviewed and accepted for the Villa Salud Catering
Booking and Reservation System.

Reviewed by: ______________________________
Role: _____________________________________
Signature: ________________________________
Date: _____________________________________

Approved by: ______________________________
Role: _____________________________________
Signature: ________________________________
Date: _____________________________________
```

Use a table with rows for Name, Role, Signature, and Date.

---

## 4. Content mapping — do not miss a page

### 4.1 Training manual structure

| Word section | Source heading | Required |
|---|---|---|
| Cover | — | Yes |
| Document control | Document control table | Yes |
| Revision history | Revision history table | Yes |
| Table of contents | Automatic TOC | Yes |
| How to use this manual | `## How to use this manual` | Yes |
| Part 0 | `# PART 0 — SYSTEM AT A GLANCE` | Yes |
| Part I | `# PART I — PATRON AND PUBLIC PAGES` | Yes |
| P-01 … P-11 | All patron/public page sections | Yes |
| Part II | `# PART II — ADMIN CONSOLE` | Yes |
| A-01 … A-21 | All admin page sections | Yes |
| Part III | `# PART III — SYSTEM FLOW` | Yes |
| F-01 … F-12 | All flow sections | Yes |
| Appendix A | Page coverage checklist | Yes |
| Appendix B | Pre-client-meeting demo script | Yes |
| Appendix C | Troubleshooting | Yes |
| Appendix D | Glossary | Yes |
| Appendix E | Facilitator notes and current limitations | Yes |
| Sign-off | Document acceptance | Yes |

### 4.2 Standalone flow document structure

| Word section | Source heading |
|---|---|
| Cover | Use a shorter cover: "System Flow — Quick Guide" |
| Document control | The flow document's control table |
| 1. Actors | `## 1. Actors` |
| 2. High-level swimlane | `## 2. High-level swimlane` |
| 3. Patron flow | `## 3. Patron flow` |
| 4. Admin flow | `## 4. Admin flow` |
| 5. Booking lifecycle | `## 5. Booking lifecycle` |
| 6. Payment flow | `## 6. Payment flow` |
| 7. Cancellation and refund flow | `## 7. Cancellation and refund flow` |
| 8. Waitlist flow | `## 8. Waitlist flow` |
| 9. Review flow | `## 9. Review flow` |
| 10. Availability and calendar flow | `## 10. Availability and calendar flow` |
| 11. Notification map | `## 11. Notification map` |
| 12. Exception flows | `## 12. Exception flows` |
| 13. One-page summary | `## 13. One-page summary for the client meeting` |

The flow document may reuse the same design language, but it should be shorter (roughly 10–15 pages). It does not need every page section.

---

## 5. Build approach

### 5.1 Preferred tools

Use the environment's **docx skill** if available. If not, use **`python-docx`**.

Recommended:

```bash
pip install python-docx
```

If the environment has LibreOffice, use it for PDF conversion:

```bash
soffice --headless --convert-to pdf --outdir docs/training/output docs/training/output/Villa_Salud_Training_Manual_v1.0.docx
```

### 5.2 Suggested build sequence

1. Create `docs/training/output/` if it does not exist.
2. Parse the Markdown source with a script or manually map the headings.
3. Build the DOCX with the styles above.
4. Reopen the DOCX with `python-docx` and validate:
   - heading count,
   - page IDs present,
   - table count,
   - placeholder count,
   - no empty sections.
5. Convert to PDF for a visual check.
6. Open the DOCX in Word/LibreOffice and confirm:
   - no repair prompt,
   - TOC field is present,
   - headers/footers are correct,
   - tables do not overflow,
   - code blocks are readable.
7. Report the output paths and any content that needed a placeholder.

### 5.3 Minimal `python-docx` starter

Use this as a starting point, not as the final script:

```python
from docx import Document
from docx.shared import Cm, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

GREEN = RGBColor(0x1B, 0x5E, 0x20)
BODY = RGBColor(0x1F, 0x29, 0x37)

doc = Document()

# Page setup
section = doc.sections[0]
section.page_width = Cm(21.0)
section.page_height = Cm(29.7)
section.top_margin = Cm(2.0)
section.bottom_margin = Cm(2.0)
section.left_margin = Cm(2.2)
section.right_margin = Cm(2.0)

# Base style
style = doc.styles["Normal"]
style.font.name = "Calibri"
style.font.size = Pt(10.5)
style.font.color.rgb = BODY
style.paragraph_format.line_spacing = 1.15
style.paragraph_format.space_after = Pt(6)

# Heading styles
for name, size, color in [
    ("Heading 1", 22, GREEN),
    ("Heading 2", 16, RGBColor(0x2E, 0x7D, 0x32)),
    ("Heading 3", 12, RGBColor(0x0A, 0x5E, 0x2F)),
]:
    s = doc.styles[name]
    s.font.name = "Calibri Light" if name != "Heading 3" else "Calibri"
    s.font.size = Pt(size)
    s.font.bold = True
    s.font.color.rgb = color
    s.paragraph_format.keep_with_next = True

# Add content, tables, callouts, code blocks, page breaks...
doc.save("docs/training/output/Villa_Salud_Training_Manual_v1.0.docx")
```

> Do not rely on the default `Table Grid` style alone. Apply the header fill, alternate row shading, borders, and cell padding explicitly so the document looks consistent in Word, LibreOffice, and Google Docs.

### 5.4 Table helper approach

For each table:

1. Create the table with the right number of rows/columns.
2. Set column widths.
3. Apply the header fill and white bold text.
4. Apply alternate row shading.
5. Set borders to 0.5 pt `#D7DFD5`.
6. Set `cantSplit` on rows and repeat the header row.
7. Add a caption.

If the table is very wide, reduce font size to 8.5 pt and use shorter cell text. Do not rotate the page unless necessary.

### 5.5 Callout helper approach

For each blockquote:

1. Create a 1×1 table.
2. Set the fill and a thick left border in the callout color.
3. Add a bold uppercase label paragraph.
4. Add the body paragraph.
5. Remove the table borders except the left accent.

### 5.6 Code block helper approach

For each fenced code block:

1. Create a 1×1 table with `#F3F4F6` fill.
2. Use Consolas 8.5–9 pt.
3. Preserve line breaks with a single paragraph per line or `add_run` with `\n`.
4. Disable smart quotes.
5. Add a caption if the block is a figure (for example, `Figure 2 — Booking lifecycle`).

---

## 6. Validation checklist

Before declaring the task complete, verify all of the following:

### Content completeness

- [ ] P-01 through P-11 are present (including P-03A waitlist).
- [ ] A-01 through A-21 are present.
- [ ] F-01 through F-12 are present.
- [ ] Appendices A–E are present.
- [ ] The sign-off page is present.
- [ ] The "critical wording" note about inquiry Completed vs reservation completed is present.
- [ ] Appendix E limitations are present.
- [ ] No page section is empty or reduced to a summary.

### Formatting

- [ ] Cover page has no header/footer.
- [ ] Body has the header and footer with page numbers.
- [ ] TOC field is present and uses heading levels 1–3.
- [ ] All H1 parts start on a new page.
- [ ] All page ID sections start on a new page.
- [ ] Table headers repeat; rows do not split.
- [ ] Code blocks preserve line breaks.
- [ ] Checkboxes are visible.
- [ ] Screenshot placeholders are present and clearly marked.
- [ ] No table overflows the page.
- [ ] No accidental blank pages.

### Quality

- [ ] File opens in Word without a repair prompt.
- [ ] File opens in LibreOffice without layout breakage.
- [ ] PDF conversion succeeds (if required).
- [ ] No lorem ipsum, placeholder marketing text, or invented features.
- [ ] No real customer data, credentials, or receipts.
- [ ] Status names match the source exactly.
- [ ] The flow document is 10–15 pages, not a copy of the full manual.

### Output

- [ ] `docs/training/output/Villa_Salud_Training_Manual_v1.0.docx`
- [ ] `docs/training/output/Villa_Salud_System_Flow_v1.0.docx`
- [ ] Optional PDFs in the same folder.
- [ ] A short build report listing any placeholders or unresolved content.

---

## 7. What to do if something is missing or ambiguous

- **A page section is missing from the Markdown:** do not invent it. Add a visible note: `[TO CONFIRM: <page> — source section missing]` and list it in the build report.
- **A status name conflicts between sections:** use the status reference in `F-10` as the authority, and flag the conflict in the build report.
- **A table is too wide:** reduce font to 8.5 pt, shorten cell text, or split the table into two tables. Do not remove columns that carry required information.
- **A screenshot is missing:** keep the placeholder. Do not substitute an unrelated image.
- **The user asks for a shorter manual:** create an executive summary as a separate document. Do not remove pages from the full manual.
- **The user asks for a different format:** keep the Markdown as the source of truth and generate the new format from it.

---

## 8. Final response format

When the documents are ready, reply with:

1. The output file paths.
2. A one-line summary of what each document contains.
3. The number of pages (if known).
4. Any placeholders or `[TO CONFIRM]` items.
5. The validation results (content, formatting, file-open check).
6. A reminder that the TOC may need **Update Field** in Word.

Keep the final response concise. Do not paste the whole manual into the chat.

---

*End of instructions.*