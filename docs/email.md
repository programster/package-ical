Sending by email
================

Gmail and Outlook show **Accept** and **Decline** buttons when the calendar is part of the email, as
`text/calendar; method=REQUEST` beside the HTML and plain text, rather than only attached. The method in the content
type must match the calendar's.

With PHPMailer, set its `Ical` property to `toString()`, and give the email an HTML body, without which PHPMailer
leaves the calendar out. Attaching it as `invite.ics` too helps mail programs that don't read the part.
