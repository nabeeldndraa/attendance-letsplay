export function getLeaderboardEarnedPoints(entry) {
  return Number(entry.earned_points ?? entry.points ?? 0);
}

export function getLeaderboardAttendancePoints(entry) {
  const score = entry.attendance_points ?? entry.attendance_score;
  return score == null ? 0 : Number(score);
}

export function hasLeaderboardAttendancePoints(entries) {
  return entries.some((entry) => entry.attendance_points != null || entry.attendance_score != null);
}

export function rankLeaderboardEntries(entries, getScore = getLeaderboardEarnedPoints) {
  return entries
    .map((entry, index) => ({ entry, index }))
    .sort((left, right) => (
      getScore(right.entry) - getScore(left.entry)
      || left.index - right.index
    ))
    .map(({ entry }, index) => ({ ...entry, rank: index + 1 }));
}
