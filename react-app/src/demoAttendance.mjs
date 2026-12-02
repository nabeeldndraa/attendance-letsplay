export function getDemoAttendanceRewards(checkin) {
  return {
    attendancePoints: Math.max(0, Number(checkin?.points_awarded) || 0),
    lpPoints: Math.max(0, Number(checkin?.lp_points_awarded) || 0),
  };
}
