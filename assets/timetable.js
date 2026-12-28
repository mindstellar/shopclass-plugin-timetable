/*
 * This file is part of the Weekly Timetable plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 *
 * Turns the timetable Text area on the listing form into rows of sessions. Each row is
 * written back to the Text area as "Mon | 18:00 | 19:00 | Yoga | Beginners".
 */
(function () {
    'use strict';

    var config = window.oscTimetable;
    if (!config) {
        return;
    }
    var t = config.text;
    var classes = config.classes || {};

    function el(tag, props) {
        var e = document.createElement(tag);
        Object.keys(props || {}).forEach(function (k) {
            if (k.indexOf('-') !== -1) {
                e.setAttribute(k, props[k]);
            } else {
                e[k] = props[k];
            }
        });
        return e;
    }

    function clean(value) {
        return value.replace(/\s*[|\r\n]+\s*/g, ' ').trim();
    }

    function build() {
        var area = document.getElementById(config.field);
        if (!area || area.dataset.timetable) {
            return;
        }
        area.dataset.timetable = '1';

        // The theme's own classes for a text box and a list, copied from the form around it.
        var form = area.form || document;
        var like = function (selector) {
            var other = form.querySelector(selector);
            return other ? other.className : '';
        };
        var inputClass = classes.input || like('input[type="text"]:not([hidden])');
        var selectClass = classes.select || like('select');
        var buttonClass = classes.button || 'btn btn-sm';
        var lines = area.value.split(/\r?\n/).map(function (line) {
            return line.split('|').map(function (s) { return s.trim(); });
        });
        // The admin must see everything that is stored, so other text keeps the plain box.
        if (config.admin && lines.some(function (p) { return !config.days[p[0]] && p.join('') !== ''; })) {
            return;
        }
        var box = el('div', {className: 'timetable-edit'});
        var rows = el('div', {className: 'timetable-edit__rows'});
        var add = el('button', {type: 'button', className: (classes.button || 'btn btn-secondary btn-sm') + ' timetable-edit__add', textContent: t.add});

        // Two selects, hour 00-23 and minute in 5-minute steps, so every browser takes the time the same way.
        function timeField(label, value) {
            var m = /^(\d{1,2}):(\d{2})(?::[\d.]+)?\s*(?:([ap])\.?\s*m\.?)?$/i.exec((value || '').trim());
            var hour = '';
            if (m) {
                var n = parseInt(m[1], 10);
                if (m[3]) {
                    n = n % 12 + (m[3].toLowerCase() === 'p' ? 12 : 0);
                }
                hour = n < 24 && parseInt(m[2], 10) < 60 ? ('0' + n).slice(-2) : '';
            }
            if (!hour) {
                m = null;
            }
            var group = el('span', {className: 'timetable-edit__time', role: 'group', 'aria-label': label});
            var h = el('select', {className: selectClass, 'aria-label': label + ' ' + t.hour});
            var min = el('select', {className: selectClass, 'aria-label': label + ' ' + t.minute});
            h.append(el('option', {value: '', textContent: '--'}));
            min.append(el('option', {value: '', textContent: '--'}));
            for (var i = 0; i < 24; i++) {
                var hh = ('0' + i).slice(-2);
                h.append(el('option', {value: hh, textContent: hh, selected: hh === hour}));
            }
            for (var j = 0; j < 60; j += 5) {
                var mm = ('0' + j).slice(-2);
                min.append(el('option', {value: mm, textContent: mm}));
            }
            if (m) {
                // A saved minute off the 5-minute steps is kept.
                if (!min.querySelector('option[value="' + m[2] + '"]')) {
                    min.append(el('option', {value: m[2], textContent: m[2]}));
                }
                min.value = m[2];
            }
            h.addEventListener('change', function () {
                if (h.value !== '' && min.value === '') {
                    min.value = '00';
                }
            });
            group.append(h, el('span', {textContent: ':', 'aria-hidden': 'true'}), min);
            group.read = function () {
                return h.value === '' ? '' : h.value + ':' + (min.value || '00');
            };
            group.clear = function () {
                h.value = '';
                min.value = '';
            };
            return group;
        }

        function save() {
            // A row with no times and no class is not a session yet, so it is not saved.
            area.value = Array.prototype.map.call(rows.children, function (row) {
                return row.fields.map(function (field) {
                    return clean(field.read ? field.read() : field.value);
                });
            }).filter(function (p) {
                return p[1] !== '' || p[2] !== '' || p[3] !== '';
            }).map(function (p) {
                return p.join(' | ');
            }).join('\n');
        }

        // A click changes the text too, so the form is told.
        function changed() {
            save();
            area.dispatchEvent(new Event('change', {bubbles: true}));
        }

        function addRow(p) {
            p = p || [];
            var row = el('div', {className: 'timetable-edit__row'});
            var day = el('select', {className: selectClass, 'aria-label': t.day});
            Object.keys(config.days).forEach(function (key) {
                day.append(el('option', {value: key, textContent: config.days[key], selected: key === p[0]}));
            });
            var start = timeField(t.start, p[1]);
            var end = timeField(t.end, p[2]);
            var title = el('input', {type: 'text', className: inputClass, value: p[3] || '', placeholder: t.title, 'aria-label': t.title});
            var note = el('input', {type: 'text', className: inputClass, value: p[4] || '', placeholder: t.note, 'aria-label': t.note});
            var actions = el('span', {className: 'timetable-edit__actions'});
            var clear = el('button', {type: 'button', className: buttonClass + ' timetable-edit__clear', textContent: t.clear});
            var remove = el('button', {type: 'button', className: buttonClass + ' timetable-edit__remove', textContent: t.remove});
            clear.addEventListener('click', function () {
                start.clear();
                end.clear();
                title.value = '';
                note.value = '';
                changed();
            });
            remove.addEventListener('click', function () {
                row.remove();
                changed();
            });
            actions.append(clear, remove);
            row.fields = [day, start, end, title, note];
            row.append(day, start, end, title, note, actions);
            rows.append(row);
            return row;
        }

        lines.forEach(function (p) {
            if (config.days[p[0]]) {
                addRow(p);
            }
        });
        if (!rows.children.length) {
            addRow();
        }
        add.addEventListener('click', function () {
            addRow().querySelector('select').focus();
            save();
        });
        box.addEventListener('input', save);
        box.addEventListener('change', save);
        box.append(rows, add);

        // The rows replace the box; an empty row of a required field is caught on save.
        area.required = false;
        area.hidden = true;
        area.after(box);
        // In the admin, opening a listing must not count as a change.
        if (!config.admin) {
            save();
        }
    }

    build();
    document.addEventListener('osc:item-fields-loaded', build);
})();
