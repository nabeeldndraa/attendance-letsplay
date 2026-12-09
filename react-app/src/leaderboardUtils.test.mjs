import test from 'node:test';
import assert from 'node:assert/strict';
import {
  getLeaderboardAttendancePoints,
  getLeaderboardEarnedPoints,
  hasLeaderboardAttendancePoints,
  rankLeaderboardEntries,
} from './leaderboardUtils.mjs';

test('leaderboard uses the score that determines position', () => {
  assert.equal(getLeaderboardEarnedPoints({ earned_points: 1560, points: 4660 }), 1560);
});

test('leaderboard falls back to points for older entries', () => {
  assert.equal(getLeaderboardEarnedPoints({ points: 1410 }), 1410);
});

test('mock leaderboard updates positions when the current player earns points', () => {
  const ranked = rankLeaderboardEntries([
    { user_id: 7, points: 1560 },
    { user_id: 1, points: 4660, is_current_user: true },
    { user_id: 9, points: 1410 },
  ]);

  assert.deepEqual(ranked.map(({ user_id, rank }) => [user_id, rank]), [
    [1, 1],
    [7, 2],
    [9, 3],
  ]);
});

test('attendance leaderboard ranks by attendance points instead of community LP', () => {
  const entries = [
    { user_id: 7, points: 2000, attendance_points: 120 },
    { user_id: 1, points: 3000, attendance_points: 90 },
  ];
  const ranked = rankLeaderboardEntries(entries, getLeaderboardAttendancePoints);

  assert.deepEqual(ranked.map(({ user_id, rank }) => [user_id, rank]), [
    [7, 1],
    [1, 2],
  ]);
});

test('attendance leaderboard availability requires an explicit attendance score', () => {
  assert.equal(hasLeaderboardAttendancePoints([{ points: 2000 }]), false);
  assert.equal(hasLeaderboardAttendancePoints([{ attendance_points: 0 }]), true);
});
