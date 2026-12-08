import test from 'node:test';
import assert from 'node:assert/strict';
import { getLeaderboardEarnedPoints, rankLeaderboardEntries } from './leaderboardUtils.mjs';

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
