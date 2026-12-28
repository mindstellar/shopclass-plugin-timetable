# Weekly Timetable

Lets posters add a weekly timetable of classes or sessions to a listing: a gym's classes,
a school's lessons, a club's training nights. The listing page shows it by day.

The timetable is saved in a normal Text area custom field, so it needs no new table and stays
with the listing if the plugin is turned off.

## Requirements

- Shopclass 7.0.0 or later
- PHP 8.0 or later

## Install

1. Open Plugins → Browse (or upload the zip from the GitHub release).
2. Install.
3. Activate.

## Set up

1. Open Forms → Manage forms and open the form for the categories that need a timetable.
2. Use Add field to add a **Text area** field, for example "Weekly timetable".
3. Open Plugins → Weekly Timetable → Settings (Plugins → Weekly Timetable on Shopclass 7.0), pick that field under *Timetable field*, and save.
   *Where it shows* then lists the categories the field's form is set for.

Under *Display*, *Week starts on* picks Monday or Sunday, and *Show as* picks a list or a week grid.

The settings page also has a short *How to use it* section.

## How it works

- On the publish and edit forms, the Text area becomes rows. Each row has a day, a start time,
  an end time, a class and details. *Add a session* adds a row.
- Each row is saved as one line of the Text area, for example
  `Mon | 18:00 | 19:00 | Yoga | Beginners`.
- The listing page shows the sessions under each day, sorted by start time. The week grid shows all
  seven days side by side, and is the list on narrow screens.
- The admin's listing editor has the same rows. On both forms, a text with other
  lines in it stays a plain text box.
- Uninstall removes the plugin's settings. The field and its values stay.

## Theme notes

The plugin sets layout only. Inputs and buttons use the theme's own styles. The listing view
uses these classes: `timetable`, `timetable__day`, `timetable__name`, `timetable__time`,
`timetable__note`. The week grid adds `timetable--week` and, on a day with no session,
`timetable__day--empty`.

## Translate

The template is `languages/timetable.pot`. Put a translation in
`languages/<locale>/messages.po` and `messages.mo`, for example `languages/de_DE/messages.mo`.

## License

GPL-3.0-or-later.
