import assert from 'node:assert/strict'
import test from 'node:test'
import { summarizeRoute } from '../src/modules/tracking/lib/route-stats.ts'

function point(time: string, speed: number, ignition: boolean | null) {
  return { latitude: -25.4, longitude: -49.2, recorded_at: `2026-12-15T${time}Z`, speed, ignition }
}

const MINUTE = 60_000

test('counts a stop only when the ignition is turned off', () => {
  const stats = summarizeRoute([
    point('12:00:00', 0, false),
    point('12:10:00', 0, true),
    point('12:12:00', 20, true),
    point('12:14:00', 0, true), // semáforo
    point('12:16:00', 20, true),
    point('12:20:00', 0, false),
    point('12:50:00', 0, false),
  ])

  assert.equal(stats.stops, 1)
  assert.equal(stats.activeMs, 10 * MINUTE)
  assert.equal(stats.stoppedMs, 40 * MINUTE)
  assert.equal(Math.round(stats.maxSpeedKmh ?? 0), 37)
})

test('keeps the last known ignition when a position does not report it', () => {
  const stats = summarizeRoute([
    point('12:00:00', 20, true),
    point('12:05:00', 0, null),
    point('12:10:00', 0, false),
  ])

  assert.equal(stats.stops, 1)
  assert.equal(stats.activeMs, 10 * MINUTE)
})

test('uses movement when the tracker never reports ignition', () => {
  const stats = summarizeRoute([
    point('12:00:00', 20, null),
    point('12:05:00', 0, null),
    point('12:15:00', 20, null),
  ])

  assert.equal(stats.stops, 1)
  assert.equal(stats.activeMs, 5 * MINUTE)
  assert.equal(stats.stoppedMs, 10 * MINUTE)
})

test('returns an empty summary for a route without positions', () => {
  assert.deepEqual(summarizeRoute([]), {
    distanceMeters: 0,
    activeMs: 0,
    stoppedMs: 0,
    maxSpeedKmh: null,
    stops: 0,
  })
})
