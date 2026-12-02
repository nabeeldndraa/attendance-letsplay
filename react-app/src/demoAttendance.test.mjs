import test from 'node:test';
import assert from 'node:assert/strict';
import { getDemoAttendanceRewards } from './demoAttendance.mjs';

test('demo attendance and LP rewards remain separate', () => {
  assert.deepEqual(getDemoAttendanceRewards({ points_awarded: 18, lp_points_awarded: 10 }), {
    attendancePoints: 18,
    lpPoints: 10,
  });
});
