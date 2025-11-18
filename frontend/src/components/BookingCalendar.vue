<template>
  <div>
    <div class="fc-toolbar">
      <button @click="viewChange('dayGridMonth')">Monthly</button>
      <button @click="viewChange('timeGridWeek')">Weekly</button>
      <button @click="viewChange('timeGridDay')">Daily</button>
    </div>

    <FullCalendar
      ref="fc"
      :plugins="plugins"
      :initialView="initialView"
      :events="events"
      :headerToolbar="false"
      :height="'auto'"
      :slotMinTime="slotMinTime"
      :slotMaxTime="slotMaxTime"
      @dateClick="onDateClick"
      @eventClick="onEventClick"
      @datesSet="onDatesSet"
    />
  </div>
</template>

<script setup>
import { ref } from 'vue'
import FullCalendar from '@fullcalendar/vue3'
import dayGridPlugin from '@fullcalendar/daygrid'
import timeGridPlugin from '@fullcalendar/timegrid'
import interactionPlugin from '@fullcalendar/interaction'
import { api } from '@/api.js'

const fc = ref(null)
const plugins = [ dayGridPlugin, timeGridPlugin, interactionPlugin ]
const initialView = 'timeGridWeek'
const events = ref([]) // { id, title, start, end, color, extendedProps }

const slotMinTime = '06:00:00'
const slotMaxTime = '23:00:00'

// ketika user klik pada tanggal (create new) — kamu bisa open modal booking
function onDateClick(info) {
  // info.dateStr, info.dayEl, info.jsEvent ...
  // redirect atau munculkan modal prefill date / time
  console.log('dateClick', info)
}

// klik event (lihat detail booking)
function onEventClick(info) {
  const ev = info.event
  // ev.extendedProps mungkin berisi status, option_id, booking_id
  console.log('clicked event', ev)
  // contoh: router.push(`/admin/bookings/${ev.extendedProps.bookingId}`)
}

// whenever calendar range berubah, fetch events for visible range
async function onDatesSet(arg) {
  // arg.startStr arg.endStr
  await loadEvents(arg.startStr, arg.endStr)
}

async function loadEvents(start, end) {
  // sesuaikan endpoint backend: /admin/bookings/events?start=YYYY-MM-DD&end=YYYY-MM-DD
  try {
    const res = await api.get('/admin/bookings/events', { params: { start, end } })
    // backend should return [{ id, title, start, end, status, option_id, ... }]
    events.value = res.data.map(e => ({
      id: e.id,
      title: e.title || e.code || `#${e.id}`,
      start: e.start, // iso
      end: e.end,     // iso optional
      color: e.status === 'paid' ? '#10b981' : (e.status === 'failed' ? '#ef4444' : '#f59e0b'),
      extendedProps: e
    }))
  } catch (err) {
    console.error('loadEvents error', err)
    events.value = []
  }
}

function viewChange(v) {
  fc.value.getApi().changeView(v)
}
</script>

<style scoped>
.fc-toolbar { display:flex; gap:8px; margin-bottom:8px; }
.fc-toolbar button { padding:6px 10px; border-radius:8px; border:1px solid #dbeafe; background:#eef2ff; cursor:pointer; }
</style>
