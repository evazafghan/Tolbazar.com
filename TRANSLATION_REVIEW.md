# Pashto and Dari review

Every Pashto (`ps`) and Dari (`fa`) text was written without a native speaker and must be reviewed before launch
(`GO_LIVE_CHECKLIST.md` 5.5). The review is done in a spreadsheet and applied by a script, so nobody has to edit
code files by hand.

## What is reviewed

| Source | Where it is shown |
|---|---|
| `web/packages/i18n/messages/{en,ps,fa}.json` | the customer, vendor and admin websites, and both Flutter apps (their `app_*.arb` files are generated from it by `scripts/build-arb.mjs`) |
| `backend/lang/{en,ps,fa}/*.php` | messages from the API: errors shown to customers and the sign-in SMS |

About 2,100 texts in each language. The `area` column says where each one is mainly shown, so a review can be
split, e.g. customer texts first (`customer website and app`, `all websites and apps`, `API messages`).

## 1. Make the spreadsheet

```bash
node web/packages/i18n/scripts/review.mjs export i18n-review.csv
```

Open it in Google Sheets (File → Import) or Excel. The file is UTF-8, so Pashto and Dari show correctly.
Do not commit it: export again for each review round.

## 2. Reviewers fill in the corrections

Columns: `key`, `area`, `en`, `ps`, `ps_corrected`, `fa`, `fa_corrected`, `reviewer_note`.

- Leave `ps_corrected` / `fa_corrected` **empty** when the current text is right. Write the full new text when it
  is not.
- Keep placeholders exactly: `{name}`, `{count}`, `{amount}` … in website texts, and `:code`, `:minutes` … in API
  texts. They are replaced by real values when the text is shown.
- Keys ending in `.one` / `.other` are the singular and plural forms of one sentence.
- Use the polite form (تاسو) throughout, as the current texts do.
- Stars (loyalty points: ps ستوري) and ratings (feedback: ps درجه بندي) are different things and must keep
  different words (`CLAUDE.md` rule 6).
- `reviewer_note` is for questions; the script ignores it.
- Do not add, delete or reorder rows, or change the `key`, `en`, `ps` and `fa` columns.

## 3. Apply the corrections

Download the sheet as CSV, then:

```bash
node web/packages/i18n/scripts/review.mjs import i18n-review.csv
pnpm --dir web --filter @tolbazar/i18n test     # every key still in all three languages; ARB files up to date
git diff                                         # read what changed before committing
```

The import changes only the corrected cells (one line per text) and regenerates the Flutter files. It refuses the
whole file, changing nothing, and lists the rows when:

- a correction adds or drops a placeholder;
- a text changed in the code since the export (export again and copy the corrections across);
- a key no longer exists.

Then run the websites' browser tests (some check Pashto wording) and commit.
