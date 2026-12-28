# Changelog

## 0.2.0

The week can start on Sunday, show as a grid, and be edited in rows in the admin.

### New
- A *Week starts on* setting: Monday or Sunday.
- A *Show as* setting: a list, or a week grid on wide screens.
- The admin's listing editor has the session rows.

### Fixed
- Editing a listing no longer drops timetable lines that are not sessions, and the listing page shows them.

## 0.1.3

### Changed
- Tested with Shopclass 7.2.

## 0.1.2

### Fixed
- Times are picked as hour and minute in 24-hour form in every browser, a row has a Clear button, and a cleared or Safari-typed time no longer stops the listing saving.

## 0.1.1

### Changed
- Admin pages are under Plugins → Weekly Timetable.

## 0.1.0

### New
- Posters fill in a weekly timetable on the listing form: a row per session with a day, start, end, class and details.
- The listing page shows the timetable by day, sorted by start time.
- The timetable is saved in a Text area custom field picked under Plugins → Weekly Timetable. The settings page shows the categories where it appears, and how to use it.
- Translation template in `languages/timetable.pot`.
