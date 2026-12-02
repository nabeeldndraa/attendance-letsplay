export function getLeaderboardEarnedPoints(entry) {
  return Number(entry.earned_points ?? entry.points ?? 0);
}

export function rankLeaderboardEntries(entries) {
  return entries
    .map((entry, index) => ({ entry, index }))
    .sort((left, right) => (
      getLeaderboardEarnedPoints(right.entry) - getLeaderboardEarnedPoints(left.entry)
      || left.index - right.index
    ))
    .map(({ entry }, index) => ({ ...entry, rank: index + 1 }));
}
