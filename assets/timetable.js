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
        var inputClass = like('input[type="text"]:not([hidden])');
        var selectClass = like('select');
        var box = el('div', {className: 'timetable-edit'});
        var rows = el('div', {className: 'timetable-edit__rows'});
        var add = el('button', {type: 'button', className: 'btn btn-secondary btn-sm timetable-edit__add', textContent: t.add});

        function save() {
            // A row with no times and no class is not a session yet, so it is not saved.
            area.value = Array.prototype.map.call(rows.children, function (row) {
                return Array.prototype.map.call(row.querySelectorAll('select, input'), function (input) {
                    return clean(input.value);
                });
            }).filter(function (p) {
                return p[1] !== '' || p[2] !== '' || p[3] !== '';
            }).map(function (p) {
                return p.join(' | ');
            }).join('\n');
        }

        function addRow(p) {
            p = p || [];
            var row = el('div', {className: 'timetable-edit__row'});
            var day = el('select', {className: selectClass, 'aria-label': t.day});
            Object.keys(config.days).forEach(function (key) {
                day.append(el('option', {value: key, textContent: config.days[key], selected: key === p[0]}));
            });
            var remove = el('button', {type: 'button', className: 'btn btn-sm timetable-edit__remove', textContent: t.remove});
            remove.addEventListener('click', function () {
                row.remove();
                save();
            });
            row.append(
                day,
                el('input', {type: 'time', className: inputClass, value: p[1] || '', 'aria-label': t.start}),
                el('input', {type: 'time', className: inputClass, value: p[2] || '', 'aria-label': t.end}),
                el('input', {type: 'text', className: inputClass, value: p[3] || '', placeholder: t.title, 'aria-label': t.title}),
                el('input', {type: 'text', className: inputClass, value: p[4] || '', placeholder: t.note, 'aria-label': t.note}),
                remove
            );
            rows.append(row);
            return row;
        }

        area.value.split(/\r?\n/).forEach(function (line) {
            var p = line.split('|').map(function (s) { return s.trim(); });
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
        save();
    }

    build();
    document.addEventListener('osc:item-fields-loaded', build);
})();
