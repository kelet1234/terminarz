document.addEventListener('DOMContentLoaded', () => {
    const events = window.TERM_EVENTS || [];
    let current = new Date();
    const calendarEl = document.getElementById('calendar');
    const currentMonthEl = document.getElementById('currentMonth');

    function formatMonthYear(date) {
        return date.toLocaleString('pl-PL', { month: 'long', year: 'numeric' });
    }

    function startOfMonth(date) {
        return new Date(date.getFullYear(), date.getMonth(), 1);
    }

    function renderWeekdays() {
        const weekdays = ['Pn','Wt','Śr','Cz','Pt','So','Nd'];
        const row = document.createElement('div');
        row.className = 'calendar-weekdays';
        weekdays.forEach(w => {
            const d = document.createElement('div');
            d.className = 'weekday';
            d.textContent = w;
            row.appendChild(d);
        });
        calendarEl.parentNode.insertBefore(row, calendarEl);
    }

    function render() {
        calendarEl.innerHTML = '';
        currentMonthEl.textContent = formatMonthYear(current);

        const first = startOfMonth(current);
        // In JS, getDay: 0=Sunday, we want week starting Monday
        const firstWeekday = (first.getDay() + 6) % 7; // 0=Mon
        const daysInMonth = new Date(current.getFullYear(), current.getMonth() + 1, 0).getDate();

        // fill empty cells before first day
        for (let i = 0; i < firstWeekday; i++) {
            const cell = document.createElement('div');
            cell.className = 'calendar-day empty';
            calendarEl.appendChild(cell);
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const cell = document.createElement('div');
            cell.className = 'calendar-day';
            const num = document.createElement('div');
            num.className = 'date-number';
            num.textContent = d;
            cell.appendChild(num);

            const dateStr = new Date(current.getFullYear(), current.getMonth(), d).toISOString().slice(0,10);
            cell.dataset.date = dateStr;
            const dayEvents = events.filter(ev => ev.date === dateStr);
            dayEvents.forEach(ev => {
                const a = document.createElement('a');
                a.className = 'event-badge';
                a.href = '?edit=' + encodeURIComponent(ev.id);
                a.textContent = ev.title;
                a.title = ev.description || ev.title;
                cell.appendChild(a);
            });

            cell.addEventListener('click', (e) => {
                // If clicked on link, let it navigate to edit
                if (e.target.tagName.toLowerCase() === 'a') return;
                // Scroll to form and set date
                const dateInput = document.querySelector('input[name="date"]');
                if (dateInput) {
                    dateInput.value = dateStr;
                    dateInput.focus();
                    window.scrollTo({ top: dateInput.getBoundingClientRect().top + window.scrollY - 20, behavior: 'smooth' });
                }
            });

            calendarEl.appendChild(cell);
        }
    }

    document.getElementById('prevMonth').addEventListener('click', () => {
        current.setMonth(current.getMonth() - 1);
        render();
    });
    document.getElementById('nextMonth').addEventListener('click', () => {
        current.setMonth(current.getMonth() + 1);
        render();
    });

    renderWeekdays();
    render();

    window.showInCalendar = function(dateStr) {
        if (!dateStr) return;
        const parts = dateStr.split('-').map(Number);
        if (parts.length < 3) return;
        const [y, m, d] = parts;
        current = new Date(y, m - 1, 1);
        render();
        // remove previous highlights
        document.querySelectorAll('.calendar-day.highlight').forEach(el => el.classList.remove('highlight'));
        const target = calendarEl.querySelector(`[data-date="${dateStr}"]`);
        if (target) {
            target.classList.add('highlight');
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => target.classList.remove('highlight'), 3000);
        }
    };

    window.showEvent = function(id) {
        if (!id) return;
        const ev = events.find(e => e.id === id);
        if (!ev) return;
        // focus calendar
        window.showInCalendar(ev.date);
        // populate sidebar preview
        const preview = document.getElementById('sidebarPreview');
        const titleEl = document.getElementById('sidebarTitle');
        const dateEl = document.getElementById('sidebarDate');
        const descEl = document.getElementById('sidebarDescription');
        const editLink = document.getElementById('sidebarEdit');
        const deleteId = document.getElementById('sidebarDeleteId');
        if (titleEl) titleEl.textContent = ev.title;
        if (dateEl) dateEl.textContent = ev.date;
        if (descEl) descEl.innerHTML = ev.description ? ev.description.replace(/\n/g, '<br>') : '';
        if (editLink) editLink.href = '?edit=' + encodeURIComponent(ev.id);
        if (deleteId) deleteId.value = ev.id;
        if (preview) preview.classList.remove('hidden');
    };
});
