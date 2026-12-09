import { useEffect, useRef, useState } from 'react';
import { getGameAsset } from '../assets';
import { PetGameAPI } from '../api';
import Icon from './Icon';
import AvatarArtwork from './AvatarArtwork';
import useLiveRefresh from '../hooks/useLiveRefresh';
import AnimatedNumber from './AnimatedNumber';
import { playSoundCue } from '../sound';
import { COSMETIC_CATALOG } from '../cosmetics/catalog';
import { AVATAR_COSMETIC_CATALOG } from '../cosmetics/avatarCatalog';
import {
  getLeaderboardAttendancePoints,
  getLeaderboardEarnedPoints,
  hasLeaderboardAttendancePoints,
  rankLeaderboardEntries,
} from '../leaderboardUtils.mjs';

const AVATAR_RENDER_CATALOG = [...COSMETIC_CATALOG, ...AVATAR_COSMETIC_CATALOG];
const DEFAULT_AVATAR_PARTS = { body: 'cream', outfit: 'none', eyes: 'round', hair: 'none', accessory: 'none', baseColor: '#FEFEFE', hairColor: '#394347' };
const DEFAULT_AVATAR_COSMETICS = { Clothes: 'avatar-clothes-1', Eyes: 'avatar-eyes-1', Hair: 'avatar-hair-1' };

function getPlayerAvatarUrl(entry) {
  const value = entry?.avatar_url || entry?.profile_photo_url || entry?.avatar || entry?.photo_url;
  return typeof value === 'string' && value.trim() ? value : null;
}

function getPlayerInitials(name) {
  return String(name || '?').trim().split(/\s+/).slice(0, 2).map((part) => part[0]?.toUpperCase() || '').join('') || '?';
}

function getAttendanceMetric(entry, name) {
  const value = entry[`${name}_count`] ?? entry[name] ?? entry.attendance?.[name] ?? 0;
  const count = Number(value);
  return Number.isFinite(count) ? count : 0;
}

function getPlayerDivision(entry) {
  const division = entry.division || entry.internship_division || entry.department;
  return typeof division === 'string' && division.trim() ? division.trim() : 'Division not assigned';
}

function getPlayerSubcategory(entry) {
  const subcategory = entry.subcategory || entry.internship_subcategory || entry.sub_category || entry.specialty || entry.role;
  return typeof subcategory === 'string' && subcategory.trim() ? subcategory.trim() : 'Role not assigned';
}

export default function LeaderboardScreen({ soundEnabled = true }) {
  const [entries, setEntries] = useState([]);
  const [leaderboardMode, setLeaderboardMode] = useState('community');
  const [modeMenuOpen, setModeMenuOpen] = useState(false);
  const [currentAvatarParts, setCurrentAvatarParts] = useState(DEFAULT_AVATAR_PARTS);
  const [currentAvatarCosmetics, setCurrentAvatarCosmetics] = useState(DEFAULT_AVATAR_COSMETICS);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const previousRanksRef = useRef(new Map());
  const hasScheduledInitialRiseRef = useRef(false);
  const [rankMovements, setRankMovements] = useState({});
  const [showInitialUserRise, setShowInitialUserRise] = useState(true);
  const movementTimeoutRef = useRef(null);
  const initialRiseTimeoutRef = useRef(null);
  const rankSoundTimeoutsRef = useRef([]);
  const modeMenuRef = useRef(null);
  const leaderboardModeRef = useRef(leaderboardMode);
  leaderboardModeRef.current = leaderboardMode;
  const soundEnabledRef = useRef(soundEnabled);
  soundEnabledRef.current = soundEnabled;
  const scoreForEntry = leaderboardMode === 'attendance'
    ? getLeaderboardAttendancePoints
    : getLeaderboardEarnedPoints;

  function playRankGainSounds(positionCount) {
    rankSoundTimeoutsRef.current.forEach(window.clearTimeout);
    rankSoundTimeoutsRef.current = Array.from(
      { length: positionCount },
      (_, index) => window.setTimeout(
        () => playSoundCue('rank-pop', soundEnabledRef.current),
        index * 145,
      ),
    );
  }

  async function loadLeaderboard({ quiet = false } = {}) {
    if (!quiet && entries.length === 0) setLoading(true);
    try {
      const [result, petState] = await Promise.all([
        PetGameAPI.getLeaderboard(),
        PetGameAPI.getPetState().catch(() => null),
      ]);
      if (petState?.avatar_parts && typeof petState.avatar_parts === 'object') {
        const { shop_items: savedCosmetics, ...savedAvatarParts } = petState.avatar_parts;
        setCurrentAvatarParts({ ...DEFAULT_AVATAR_PARTS, ...savedAvatarParts });
        setCurrentAvatarCosmetics({ ...DEFAULT_AVATAR_COSMETICS, ...(savedCosmetics && typeof savedCosmetics === 'object' ? savedCosmetics : {}) });
      }
      const receivedEntries = Array.isArray(result.entries) ? result.entries : [];
      const score = leaderboardModeRef.current === 'attendance'
        ? getLeaderboardAttendancePoints
        : getLeaderboardEarnedPoints;
      const rankedEntries = rankLeaderboardEntries(receivedEntries, score);
      const displayedEntries = rankedEntries.filter((entry) => entry.rank <= 30 || entry.is_current_user);
      const nextMovements = {};
      const currentUser = displayedEntries.find((entry) => entry.is_current_user);
      const previousOwnRank = currentUser
        ? previousRanksRef.current.get(currentUser.user_id)
        : undefined;
      if (currentUser && previousOwnRank === undefined && !hasScheduledInitialRiseRef.current) {
        hasScheduledInitialRiseRef.current = true;
        playRankGainSounds(Math.max(0, Math.min(30, Math.ceil(currentUser.rank / 10) * 10) - currentUser.rank));
      } else if (previousOwnRank !== undefined && currentUser && currentUser.rank < previousOwnRank) {
        playRankGainSounds(previousOwnRank - currentUser.rank);
      }
      displayedEntries.forEach((entry) => {
        const previousRank = previousRanksRef.current.get(entry.user_id);
        if (previousRank !== undefined && previousRank !== entry.rank) {
          nextMovements[entry.user_id] = entry.rank < previousRank ? 'rank-up' : 'rank-down';
        }
      });
      previousRanksRef.current = new Map(rankedEntries.map((entry) => [entry.user_id, entry.rank]));
      setEntries(receivedEntries);
      if (showInitialUserRise && displayedEntries.some((entry) => entry.is_current_user)) {
        window.clearTimeout(initialRiseTimeoutRef.current);
        initialRiseTimeoutRef.current = window.setTimeout(() => setShowInitialUserRise(false), 1200);
      }
      if (Object.keys(nextMovements).length > 0) {
        setRankMovements(nextMovements);
        window.clearTimeout(movementTimeoutRef.current);
        movementTimeoutRef.current = window.setTimeout(() => setRankMovements({}), 900);
      }
      setError(null);
    } catch (loadError) {
      setError(loadError.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadLeaderboard();
    return () => {
      window.clearTimeout(movementTimeoutRef.current);
      window.clearTimeout(initialRiseTimeoutRef.current);
      rankSoundTimeoutsRef.current.forEach(window.clearTimeout);
    };
  }, []);

  useLiveRefresh(loadLeaderboard, 10000);

  useEffect(() => {
    if (!modeMenuOpen) return undefined;
    const closeOnOutsideClick = (event) => {
      if (!modeMenuRef.current?.contains(event.target)) setModeMenuOpen(false);
    };
    const closeOnEscape = (event) => {
      if (event.key === 'Escape') setModeMenuOpen(false);
    };
    document.addEventListener('pointerdown', closeOnOutsideClick);
    document.addEventListener('keydown', closeOnEscape);
    return () => {
      document.removeEventListener('pointerdown', closeOnOutsideClick);
      document.removeEventListener('keydown', closeOnEscape);
    };
  }, [modeMenuOpen]);

  const hasAttendanceData = hasLeaderboardAttendancePoints(entries);
  const rankedEntries = rankLeaderboardEntries(entries, scoreForEntry);
  const displayedEntries = rankedEntries.filter((entry) => entry.rank <= 30 || entry.is_current_user);
  const topThree = [2, 1, 3]
    .map((rank) => displayedEntries.find((entry) => entry.rank === rank))
    .filter(Boolean);
  const modeLabel = leaderboardMode === 'attendance' ? 'Attendance leaderboard' : 'Community leaderboard';

  function chooseLeaderboardMode(mode) {
    if (mode !== leaderboardMode) playSoundCue('leaderboard-switch', soundEnabled);
    setLeaderboardMode(mode);
    setModeMenuOpen(false);
    setRankMovements({});
    const nextScore = mode === 'attendance' ? getLeaderboardAttendancePoints : getLeaderboardEarnedPoints;
    previousRanksRef.current = new Map(rankLeaderboardEntries(entries, nextScore).map((entry) => [entry.user_id, entry.rank]));
  }

  return (
    <section className="petgame-rank-view" aria-labelledby="petgame-rank-title">
      <div className="petgame-section-heading">
        <div>
          <span className="petgame-eyebrow">{leaderboardMode === 'attendance' ? 'ATTENDANCE' : 'THE COMMUNITY'}</span>
          <h1 id="petgame-rank-title">Leaderboard</h1>
        </div>
        <div className="petgame-rank-mode-menu" ref={modeMenuRef}>
          <button
            className="petgame-rank-icon petgame-rank-mode-trigger"
            type="button"
            aria-label={`Change leaderboard type. Current: ${modeLabel}`}
            aria-expanded={modeMenuOpen}
            aria-controls="petgame-rank-mode-options"
            onClick={() => setModeMenuOpen((open) => !open)}
          >
            <Icon name="rank" size={23} />
          </button>
          {modeMenuOpen && (
            <div className="petgame-rank-mode-popover" id="petgame-rank-mode-options" role="group" aria-label="Leaderboard type">
              <button
                type="button"
                aria-pressed={leaderboardMode === 'community'}
                onClick={() => chooseLeaderboardMode('community')}
              >
                <Icon name="rank" size={17} />
                <span><strong>Community</strong><small>Ranked by LP earned</small></span>
                {leaderboardMode === 'community' && <Icon name="check" size={16} />}
              </button>
              <button
                type="button"
                aria-pressed={leaderboardMode === 'attendance'}
                onClick={() => chooseLeaderboardMode('attendance')}
              >
                <Icon name="clock" size={17} />
                <span><strong>Attendance</strong><small>Ranked by attendance points</small></span>
                {leaderboardMode === 'attendance' && <Icon name="check" size={16} />}
              </button>
            </div>
          )}
        </div>
      </div>

      <div
        className="petgame-rank-banner"
        data-leaderboard-mode={leaderboardMode}
        style={getGameAsset('leaderboardBanner') ? { backgroundImage: `url("${getGameAsset('leaderboardBanner')}")` } : undefined}
      >
        <div>
          <span className="petgame-eyebrow">{leaderboardMode === 'attendance' ? 'CONSISTENCY COUNTS' : 'A LITTLE FRIENDLY COMPETITION'}</span>
          <strong>{leaderboardMode === 'attendance' ? 'Show up and climb the ranks.' : 'Check your leaderboard!'}</strong>
          <span>{leaderboardMode === 'attendance' ? 'Ranked by attendance points earned.' : 'Every point brings you one step closer.'}</span>
        </div>
        {getGameAsset('leaderboardMascot') ? (
          <img className="petgame-banner-mascot" src={getGameAsset('leaderboardMascot')} alt="" />
        ) : (
          <div className="petgame-banner-art" aria-hidden="true">
            <Icon name="rank" size={38} />
          </div>
        )}
        <div className="petgame-rank-cheer" aria-hidden="true">
          <Icon name="rank" size={15} />
          <span>Keep showing up<br /><strong>you&apos;re doing great</strong></span>
        </div>
      </div>

      {error && (
        <div className="petgame-banner-error" role="alert">
          {error}
          <button type="button" onClick={loadLeaderboard}>Try again</button>
        </div>
      )}

      {loading ? (
        <div className="petgame-inline-loading">Loading the leaderboard…</div>
      ) : leaderboardMode === 'attendance' && entries.length > 0 && !hasAttendanceData ? (
        <div className="petgame-rank-unavailable" role="status">
          <span className="petgame-rank-unavailable-icon"><Icon name="clock" size={22} /></span>
          <div>
            <strong>Attendance rankings aren&apos;t available yet</strong>
            <p>The leaderboard data needs to include attendance points for each player.</p>
          </div>
        </div>
      ) : displayedEntries.length === 0 ? (
        <div className="petgame-setup-note">
          <span className="petgame-setup-icon"><Icon name="rank" size={21} /></span>
          <div>
            <strong>The leaderboard is getting started</strong>
            <p>Earn points from attendance to appear here.</p>
          </div>
        </div>
      ) : (
        <>
          <div className={`petgame-rank-board is-${leaderboardMode}`}>
            <div className="petgame-podium" aria-label="Top three">
              {topThree.map((entry) => (
                <div
                  className={`petgame-podium-player podium-${entry.rank}${entry.is_current_user ? ' is-you' : ''}${rankMovements[entry.user_id] ? ` ${rankMovements[entry.user_id]}` : ''}`}
                  key={entry.user_id}
                >
                  <div className="petgame-podium-riser" aria-hidden="true" />
                  <div className="petgame-podium-block">{entry.rank}</div>
                  {entry.rank === 1 && <span className="petgame-podium-leader-highlight">TOP PLAYER</span>}
                  <div className={`petgame-player-avatar${entry.is_current_user ? ' is-custom-avatar' : ''}`} aria-label={`${entry.name} profile picture`}>
                    {entry.is_current_user ? (
                      <AvatarArtwork mood="neutral" parts={currentAvatarParts} cosmetics={currentAvatarCosmetics} cosmeticItems={AVATAR_RENDER_CATALOG} />
                    ) : getPlayerAvatarUrl(entry) ? (
                      <img src={getPlayerAvatarUrl(entry)} alt="" />
                    ) : <span className="petgame-avatar-initials">{getPlayerInitials(entry.name)}</span>}
                  </div>
                  <strong>{entry.name}</strong>
                  <span className="petgame-podium-score"><AnimatedNumber value={scoreForEntry(entry)} /> {leaderboardMode === 'attendance' ? 'AP' : 'LP'}</span>
                  <span className="petgame-podium-division">{getPlayerDivision(entry)}</span>
                  <span className="petgame-podium-subcategory">{getPlayerSubcategory(entry)}</span>
                </div>
              ))}
            </div>

            <div className="petgame-rank-table-scroll">
              <div className={`petgame-position-heading${leaderboardMode === 'attendance' ? ' is-attendance' : ''}`}>
                <span>RANK</span>
                <span>PLAYER</span>
                <span>DIVISION / ROLE</span>
                <span>{leaderboardMode === 'attendance' ? 'ATTENDANCE' : hasAttendanceData ? 'LP / ATTENDANCE' : 'POINTS'}</span>
                {leaderboardMode === 'attendance' && (
                  <>
                    <span>ON TIME</span>
                    <span>LATE</span>
                    <span>PERMISSION</span>
                    <span>ABSENT</span>
                  </>
                )}
              </div>
              <ol className={`petgame-rank-list${leaderboardMode === 'attendance' ? ' is-attendance' : ''}`}>
                {displayedEntries.map((entry) => (
                  <li
                    style={entry.is_current_user && showInitialUserRise ? { '--rank-rise-distance': `${(Math.max(0, Math.min(30, Math.ceil(entry.rank / 10) * 10) - entry.rank) + 1) * 48}px` } : undefined}
                    className={`petgame-rank-row${entry.is_current_user ? ' is-you' : ''}${entry.rank > 1 && (entry.rank - 1) % 10 === 0 ? ' has-rank-divider' : ''}${entry.is_current_user && showInitialUserRise ? ' rank-intro' : ''}${rankMovements[entry.user_id] ? ` ${rankMovements[entry.user_id]}` : ''}`}
                    data-divider-label={entry.rank > 1 && (entry.rank - 1) % 10 === 0 ? `TOP ${entry.rank - 1}` : undefined}
                    key={entry.user_id}
                  >
                    <span className="petgame-rank-number">{entry.rank}</span>
                    <span className="petgame-rank-player">
                      <span className={`petgame-rank-player-icon${entry.is_current_user ? ' is-custom-avatar' : ''}`}>
                        {entry.is_current_user ? (
                          <AvatarArtwork mood="neutral" parts={currentAvatarParts} cosmetics={currentAvatarCosmetics} cosmeticItems={AVATAR_RENDER_CATALOG} />
                        ) : getPlayerAvatarUrl(entry) ? (
                          <img src={getPlayerAvatarUrl(entry)} alt="" />
                        ) : (
                          <span className="petgame-avatar-initials">{getPlayerInitials(entry.name)}</span>
                        )}
                      </span>
                      <strong>{entry.name}</strong>
                    </span>
                    <span className="petgame-rank-division">
                      <strong>{getPlayerDivision(entry)}</strong>
                      <small>{getPlayerSubcategory(entry)}</small>
                    </span>
                    <span className="petgame-rank-points">
                      <span className="petgame-rank-score">
                        <AnimatedNumber value={scoreForEntry(entry)} /> <small>{leaderboardMode === 'attendance' ? 'AP' : 'LP earned'}</small>
                      </span>
                      {leaderboardMode === 'community' && hasAttendanceData && (
                        <span className="petgame-rank-attendance-points">
                          <AnimatedNumber value={getLeaderboardAttendancePoints(entry)} /> AP
                        </span>
                      )}
                      {leaderboardMode === 'community' && entry.available_lp != null && <small className="petgame-rank-balance">{Number(entry.available_lp).toLocaleString()} LP available</small>}
                    </span>
                    {leaderboardMode === 'attendance' && (
                      <>
                        <span className="petgame-rank-metric">{getAttendanceMetric(entry, 'on_time')}</span>
                        <span className="petgame-rank-metric">{getAttendanceMetric(entry, 'late')}</span>
                        <span className="petgame-rank-metric">{getAttendanceMetric(entry, 'permission')}</span>
                        <span className="petgame-rank-metric">{getAttendanceMetric(entry, 'absent')}</span>
                      </>
                    )}
                  </li>
                ))}
              </ol>
            </div>
            <p className="petgame-rank-caption">
              {leaderboardMode === 'attendance'
                ? 'Ranked by attendance points · Profile pictures are kept with each player.'
                : 'Ranked by total LP earned · Available LP is shown separately.'}
            </p>
          </div>
        </>
      )}
    </section>
  );
}
