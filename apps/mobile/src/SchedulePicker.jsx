import { useState } from "react";
import { Pressable, StyleSheet, View } from "react-native";
import { c, Icon, s, T } from "./ui";

const WEEKDAYS = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
const MONTHS = [
  "January",
  "February",
  "March",
  "April",
  "May",
  "June",
  "July",
  "August",
  "September",
  "October",
  "November",
  "December",
];
const SHORT_MONTHS = [
  "Jan",
  "Feb",
  "Mar",
  "Apr",
  "May",
  "Jun",
  "Jul",
  "Aug",
  "Sep",
  "Oct",
  "Nov",
  "Dec",
];
const SHORT_DAYS = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

function startOfDay(d) {
  return new Date(d.getFullYear(), d.getMonth(), d.getDate());
}

function sameDay(a, b) {
  return (
    a.getFullYear() === b.getFullYear() &&
    a.getMonth() === b.getMonth() &&
    a.getDate() === b.getDate()
  );
}

function formatTime12(hour24, minute) {
  const period = hour24 >= 12 ? "PM" : "AM";
  const h12 = hour24 % 12 === 0 ? 12 : hour24 % 12;
  return `${h12}:${String(minute).padStart(2, "0")} ${period}`;
}

export function formatScheduleLabel(date, hour24, minute) {
  const today = startOfDay(new Date());
  const tomorrow = new Date(today);
  tomorrow.setDate(today.getDate() + 1);
  const dayLabel = sameDay(date, today)
    ? "Today"
    : sameDay(date, tomorrow)
      ? "Tomorrow"
      : `${SHORT_DAYS[date.getDay()]}, ${date.getDate()} ${SHORT_MONTHS[date.getMonth()]}`;
  return `${dayLabel} · ${formatTime12(hour24, minute)}`;
}

export default function SchedulePicker({
  scheduleMinutes,
  onChange, // ({ scheduleMinutes, scheduledAt }) => void
}) {
  const [now] = useState(() => new Date());
  const defaultFuture = new Date(now.getTime() + Math.max(30, scheduleMinutes || 30) * 60000);
  const roundedMin = Math.floor(defaultFuture.getMinutes() / 5) * 5;

  const [mode, setMode] = useState(scheduleMinutes > 0 ? "schedule" : "now");
  const [viewMonth, setViewMonth] = useState(
    () => new Date(defaultFuture.getFullYear(), defaultFuture.getMonth(), 1),
  );
  const [selectedDate, setSelectedDate] = useState(() => startOfDay(defaultFuture));
  const [hour24, setHour24] = useState(defaultFuture.getHours());
  const [minute, setMinute] = useState(roundedMin);
  const [showCalendar, setShowCalendar] = useState(scheduleMinutes > 0);

  const today = startOfDay(new Date());
  const maxDate = new Date(today);
  maxDate.setDate(today.getDate() + 30);

  function emitScheduled(d, h24, min) {
    const target = new Date(d.getFullYear(), d.getMonth(), d.getDate(), h24, min, 0, 0);
    const diffMin = Math.round((target.getTime() - Date.now()) / 60000);
    const safeMin = Math.max(5, Math.min(43200, diffMin));
    onChange({
      scheduleMinutes: safeMin,
      scheduledAt: formatScheduleLabel(d, h24, min),
      isPast: diffMin <= 0,
    });
  }

  function switchMode(nextMode) {
    setMode(nextMode);
    if (nextMode === "now") {
      setShowCalendar(false);
      onChange({ scheduleMinutes: 0, scheduledAt: null, isPast: false });
    } else {
      setShowCalendar(true);
      emitScheduled(selectedDate, hour24, minute);
    }
  }

  function changeDate(d) {
    setSelectedDate(d);
    emitScheduled(d, hour24, minute);
  }

  function stepHour(delta) {
    const nextH = (hour24 + delta + 24) % 24;
    setHour24(nextH);
    emitScheduled(selectedDate, nextH, minute);
  }

  function stepMinute(delta) {
    const nextM = (minute + delta + 60) % 60;
    setMinute(nextM);
    emitScheduled(selectedDate, hour24, nextM);
  }

  function togglePeriod(targetPeriod) {
    const isPM = hour24 >= 12;
    let nextH = hour24;
    if (targetPeriod === "PM" && !isPM) nextH = hour24 + 12;
    if (targetPeriod === "AM" && isPM) nextH = hour24 - 12;
    setHour24(nextH);
    emitScheduled(selectedDate, nextH, minute);
  }

  function applyQuickOffset(mins) {
    const target = new Date(Date.now() + mins * 60000);
    const d = startOfDay(target);
    const h = target.getHours();
    const m = Math.floor(target.getMinutes() / 5) * 5;
    setMode("schedule");
    setShowCalendar(true);
    setSelectedDate(d);
    setViewMonth(new Date(d.getFullYear(), d.getMonth(), 1));
    setHour24(h);
    setMinute(m);
    emitScheduled(d, h, m);
  }

  // Build calendar cells for viewMonth
  const firstWeekday = viewMonth.getDay();
  const daysInMonth = new Date(
    viewMonth.getFullYear(),
    viewMonth.getMonth() + 1,
    0,
  ).getDate();
  const cells = [];
  for (let i = 0; i < firstWeekday; i++) cells.push(null);
  for (let day = 1; day <= daysInMonth; day++) {
    cells.push(new Date(viewMonth.getFullYear(), viewMonth.getMonth(), day));
  }

  const h12 = hour24 % 12 === 0 ? 12 : hour24 % 12;
  const period = hour24 >= 12 ? "PM" : "AM";
  const targetTimestamp = new Date(
    selectedDate.getFullYear(),
    selectedDate.getMonth(),
    selectedDate.getDate(),
    hour24,
    minute,
  ).getTime();
  const isPastSelection = mode === "schedule" && targetTimestamp <= Date.now();

  return (
    <View style={s.group}>
      <View style={s.between}>
        <T semi size={13} color={c.muted}>
          Pickup date & time
        </T>
        {mode === "schedule" && (
          <View style={sp.summaryPill}>
            <Icon name="calendar" size={12} color={c.ink} />
            <T bold size={11} color={c.ink}>
              {formatScheduleLabel(selectedDate, hour24, minute)}
            </T>
          </View>
        )}
      </View>

      {/* Mode Switch: Now vs Calendar & Clock */}
      <View style={sp.modeRow}>
        <Pressable
          accessibilityRole="radio"
          accessibilityState={{ checked: mode === "now" }}
          onPress={() => switchMode("now")}
          style={[sp.modeBtn, mode === "now" && sp.modeBtnActive]}
        >
          <Icon
            name="zap"
            size={15}
            color={mode === "now" ? c.primary : c.muted}
          />
          <View>
            <T bold size={13} color={mode === "now" ? c.white : c.primaryText}>
              Pick up now
            </T>
            <T size={11} color={mode === "now" ? "#CCCCCC" : c.muted}>
              Immediate dispatch
            </T>
          </View>
        </Pressable>

        <Pressable
          accessibilityRole="radio"
          accessibilityState={{ checked: mode === "schedule" }}
          onPress={() => switchMode("schedule")}
          style={[sp.modeBtn, mode === "schedule" && sp.modeBtnActive]}
        >
          <Icon
            name="calendar"
            size={15}
            color={mode === "schedule" ? c.primary : c.muted}
          />
          <View style={{ flex: 1 }}>
            <T bold size={13} color={mode === "schedule" ? c.white : c.primaryText}>
              Schedule
            </T>
            <T
              size={11}
              color={mode === "schedule" ? "#CCCCCC" : c.muted}
              numberOfLines={1}
            >
              {mode === "schedule"
                ? formatScheduleLabel(selectedDate, hour24, minute)
                : "Clock & calendar"}
            </T>
          </View>
        </Pressable>
      </View>

      {mode === "schedule" && (
        <View style={sp.pickerCard}>
          {/* Quick Time Offsets */}
          <View style={sp.quickRow}>
            {[
              [30, "+30 min"],
              [60, "+1 hr"],
              [120, "+2 hrs"],
            ].map(([mins, label]) => (
              <Pressable
                key={mins}
                onPress={() => applyQuickOffset(mins)}
                style={sp.quickChip}
              >
                <Icon name="clock" size={12} color={c.primaryDeep} />
                <T semi size={12} color={c.ink}>
                  {label}
                </T>
              </Pressable>
            ))}
            <Pressable
              onPress={() => setShowCalendar(!showCalendar)}
              style={[sp.quickChip, { marginLeft: "auto" }]}
            >
              <Icon
                name={showCalendar ? "chevron-up" : "calendar"}
                size={12}
                color={c.ink}
              />
              <T semi size={12} color={c.ink}>
                {showCalendar ? "Hide calendar" : "Calendar"}
              </T>
            </Pressable>
          </View>

          {/* Interactive Month Calendar */}
          {showCalendar && (
            <View style={sp.calendarBox}>
              <View style={s.between}>
                <Pressable
                  onPress={() =>
                    setViewMonth(
                      new Date(viewMonth.getFullYear(), viewMonth.getMonth() - 1, 1),
                    )
                  }
                  style={sp.navArrow}
                  accessibilityLabel="Previous month"
                >
                  <Icon name="chevron-left" size={16} color={c.ink} />
                </Pressable>
                <T bold size={14}>
                  {MONTHS[viewMonth.getMonth()]} {viewMonth.getFullYear()}
                </T>
                <Pressable
                  onPress={() =>
                    setViewMonth(
                      new Date(viewMonth.getFullYear(), viewMonth.getMonth() + 1, 1),
                    )
                  }
                  style={sp.navArrow}
                  accessibilityLabel="Next month"
                >
                  <Icon name="chevron-right" size={16} color={c.ink} />
                </Pressable>
              </View>

              <View style={sp.weekRow}>
                {WEEKDAYS.map((wd) => (
                  <View key={wd} style={sp.dayCell}>
                    <T semi size={11} color={c.regularText}>
                      {wd}
                    </T>
                  </View>
                ))}
              </View>

              <View style={sp.daysGrid}>
                {cells.map((cell, idx) => {
                  if (!cell) return <View key={`e-${idx}`} style={sp.dayCell} />;
                  const disabled = cell < today || cell > maxDate;
                  const active = sameDay(cell, selectedDate);
                  const isToday = sameDay(cell, today);
                  return (
                    <Pressable
                      key={cell.toISOString()}
                      disabled={disabled}
                      onPress={() => changeDate(cell)}
                      style={[
                        sp.dayCell,
                        sp.dayBtn,
                        isToday && !active && sp.dayToday,
                        active && sp.dayActive,
                        disabled && { opacity: 0.3 },
                      ]}
                      accessibilityRole="button"
                      accessibilityLabel={cell.toDateString()}
                    >
                      <T
                        bold={active || isToday}
                        size={13}
                        color={active ? c.ink : c.primaryText}
                      >
                        {cell.getDate()}
                      </T>
                    </Pressable>
                  );
                })}
              </View>
            </View>
          )}

          {/* Interactive Clock Selector */}
          <View style={sp.clockBox}>
            <View style={s.row}>
              <Icon name="clock" size={16} color={c.primaryDeep} />
              <T bold size={13} color={c.ink}>
                Select pickup time
              </T>
            </View>

            <View style={sp.clockControls}>
              {/* Hour Dial */}
              <View style={sp.dialCol}>
                <Pressable
                  onPress={() => stepHour(1)}
                  style={sp.dialArrow}
                  accessibilityLabel="Increase hour"
                >
                  <Icon name="chevron-up" size={16} color={c.ink} />
                </Pressable>
                <View style={sp.dialReadout}>
                  <T weight="extra" tabular size={22}>
                    {String(h12).padStart(2, "0")}
                  </T>
                </View>
                <Pressable
                  onPress={() => stepHour(-1)}
                  style={sp.dialArrow}
                  accessibilityLabel="Decrease hour"
                >
                  <Icon name="chevron-down" size={16} color={c.ink} />
                </Pressable>
              </View>

              <T weight="extra" size={22} color={c.muted}>
                :
              </T>

              {/* Minute Dial */}
              <View style={sp.dialCol}>
                <Pressable
                  onPress={() => stepMinute(5)}
                  style={sp.dialArrow}
                  accessibilityLabel="Increase minutes"
                >
                  <Icon name="chevron-up" size={16} color={c.ink} />
                </Pressable>
                <View style={sp.dialReadout}>
                  <T weight="extra" tabular size={22}>
                    {String(minute).padStart(2, "0")}
                  </T>
                </View>
                <Pressable
                  onPress={() => stepMinute(-5)}
                  style={sp.dialArrow}
                  accessibilityLabel="Decrease minutes"
                >
                  <Icon name="chevron-down" size={16} color={c.ink} />
                </Pressable>
              </View>

              {/* AM / PM Toggle */}
              <View style={sp.ampmCol}>
                {["AM", "PM"].map((p) => {
                  const active = period === p;
                  return (
                    <Pressable
                      key={p}
                      onPress={() => togglePeriod(p)}
                      style={[sp.ampmBtn, active && sp.ampmBtnActive]}
                    >
                      <T bold size={12} color={active ? c.ink : c.muted}>
                        {p}
                      </T>
                    </Pressable>
                  );
                })}
              </View>
            </View>

            {isPastSelection && (
              <T size={11} color={c.alert}>
                Selected time has passed today — advance the clock or choose a future date.
              </T>
            )}
          </View>
        </View>
      )}
    </View>
  );
}

const sp = StyleSheet.create({
  summaryPill: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    backgroundColor: c.primarySoft,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: c.primary,
  },
  modeRow: {
    flexDirection: "row",
    gap: 10,
  },
  modeBtn: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    padding: 12,
    borderRadius: 14,
    backgroundColor: c.bg,
    borderWidth: 1,
    borderColor: c.border,
  },
  modeBtnActive: {
    backgroundColor: c.ink,
    borderColor: c.ink,
  },
  pickerCard: {
    backgroundColor: c.bottomSheet,
    borderRadius: 14,
    padding: 12,
    gap: 12,
    borderWidth: 1,
    borderColor: c.border,
  },
  quickRow: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 6,
  },
  quickChip: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    backgroundColor: c.white,
    borderWidth: 1,
    borderColor: c.border,
    borderRadius: 16,
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  calendarBox: {
    backgroundColor: c.white,
    borderRadius: 12,
    padding: 10,
    gap: 8,
    borderWidth: 1,
    borderColor: c.border,
  },
  navArrow: {
    width: 30,
    height: 30,
    borderRadius: 10,
    backgroundColor: c.bg,
    alignItems: "center",
    justifyContent: "center",
  },
  weekRow: {
    flexDirection: "row",
  },
  daysGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
  },
  dayCell: {
    width: "14.28%",
    alignItems: "center",
    justifyContent: "center",
    paddingVertical: 4,
  },
  dayBtn: {
    height: 34,
    borderRadius: 10,
  },
  dayToday: {
    borderWidth: 1,
    borderColor: c.primary,
  },
  dayActive: {
    backgroundColor: c.primary,
  },
  clockBox: {
    backgroundColor: c.white,
    borderRadius: 12,
    padding: 12,
    gap: 10,
    borderWidth: 1,
    borderColor: c.border,
  },
  clockControls: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 12,
  },
  dialCol: {
    alignItems: "center",
    gap: 4,
  },
  dialArrow: {
    width: 48,
    height: 28,
    borderRadius: 8,
    backgroundColor: c.bg,
    alignItems: "center",
    justifyContent: "center",
  },
  dialReadout: {
    width: 54,
    height: 44,
    borderRadius: 12,
    backgroundColor: c.primarySoft,
    borderWidth: 1,
    borderColor: c.primary,
    alignItems: "center",
    justifyContent: "center",
  },
  ampmCol: {
    gap: 6,
    marginLeft: 4,
  },
  ampmBtn: {
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 10,
    backgroundColor: c.bg,
    borderWidth: 1,
    borderColor: c.border,
    alignItems: "center",
  },
  ampmBtnActive: {
    backgroundColor: c.primary,
    borderColor: c.primary,
  },
});
