# Six-minute application walkthrough

Record the running app with your own voice. Use only the local demo credentials. Start from a fresh seeded checkout and keep the server running. Prepare the README API examples in a second terminal.

| Time | Demonstration |
|---|---|
| 0:00–0:45 | Load merchant 1 with demo-1. Point out the current month, units and included allowance. |
| 0:45–1:35 | Show the five highest users, projected overage, flagged customers and daily totals. Explain the comparison dates displayed on screen. |
| 1:35–2:30 | Note Craft Foods usage. Send the first two usage requests in the README. Show the same ID with 201 then 200. Change only the units and resend with the same ID to show 409. |
| 2:30–3:20 | Run php artisan meter:run and php artisan queue:work --stop-when-empty. Click Load dashboard again. Check the single increase of 750 units for Craft Foods and the daily total. |
| 3:20–4:05 | Send the plan change request. Reload and show the Growth subscription count and the revised allowance. |
| 4:05–5:15 | Expand the previous month's Beta Retail invoice for the split between plans, then Lotus Labs for a partial month. Point out base fees, units and overage. Show that running the jobs again leaves the same invoice IDs. |
| 5:15–6:00 | Try merchant 2 with demo-1, then load it with demo-2. Show the separate customer list. Summarize when totals refresh and invoices appear. |

Before sending, create a private GitHub repository, push the extracted source including prompts, and give the HR-provided recipients access to both the repository and the recording. Verify both links and share them within the stated three-day window. If you use additional AI prompts, append them verbatim in order before submission.
