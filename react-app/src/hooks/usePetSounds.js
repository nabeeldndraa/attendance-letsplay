import { useCallback, useEffect, useRef, useState } from 'react';
import { zzfx } from 'zzfx';

const STORAGE_KEY = 'pet_sfx_muted';
const PRESETS = {
  // Short, punchy arcade controls: crisp attack, low volume, almost no tail.
  clockIn: [0.72,,587.33,.002,.025,.09,1,1.65,2],
  feedPet: [0.58,,740,.002,.025,.10,1,1.8,5],
  warning: [0.48,,165,.002,.045,.11,1,1.35,-5],
  click: [0.34,,760,.001,.012,.035,1,1.7,1],
  select: [0.42,,880,.001,.018,.055,1,1.8,2],
  drawer: [0.42,,420,.002,.025,.075,1,1.5,-2],
  itemPreview: [0.54,,660,.002,.035,.12,1,1.7,4],
  redeem: [0.5,,520,.002,.03,.09,1,1.5,2],
  redeemSuccess: [0.76,,659.25,.002,.04,.13,1,1.8,4],
  purchaseSuccess: [0.82,,523.25,.002,.05,.15,1,1.8,5],
  reward: [0.88,,783.99,.002,.06,.19,1,1.9,7],
  error: [0.42,,190,.002,.04,.10,1,1.4,-4],
  petPlay: [0.55,,660,.002,.035,.11,1,1.9,8],
  petClean: [0.42,,920,.002,.025,.08,1,1.7,3],
  transition: [0.34,,440,.002,.025,.065,1,1.45,-2],
  cardDraw: [0.48,,330,.002,.035,.11,1,1.5,7],
  cardReveal: [0.72,,587.33,.002,.05,.16,1,1.8,8],
};

function readMuted() {
  try { return window.localStorage.getItem(STORAGE_KEY) === 'true'; }
  catch { return false; }
}

export default function usePetSounds() {
  const [isMuted, setIsMuted] = useState(readMuted);
  const timers = useRef([]);
  const mutedRef = useRef(isMuted);
  mutedRef.current = isMuted;

  useEffect(() => () => timers.current.forEach((timer) => window.clearTimeout(timer)), []);

  const setMuted = useCallback((muted) => {
    const next = Boolean(muted);
    setIsMuted(next);
    try { window.localStorage.setItem(STORAGE_KEY, String(next)); } catch { /* storage may be unavailable */ }
  }, []);
  const toggleMute = useCallback(() => setMuted(!mutedRef.current), [setMuted]);

  const play = useCallback((preset, enabled = true) => {
    if (mutedRef.current || !enabled) return;
    const params = PRESETS[preset];
    if (params) {
      try { zzfx(...params); } catch (error) { console.warn('[petgame] SFX playback failed.', error); }
    }
  }, []);

  const clockIn = useCallback((enabled = true) => play('clockIn', enabled), [play]);
  const feedPet = useCallback((enabled = true) => play('feedPet', enabled), [play]);
  const warning = useCallback((enabled = true) => play('warning', enabled), [play]);
  const click = useCallback((enabled = true) => play('click', enabled), [play]);
  const select = useCallback((enabled = true) => play('select', enabled), [play]);
  const drawer = useCallback((enabled = true) => play('drawer', enabled), [play]);
  const itemPreview = useCallback((enabled = true) => play('itemPreview', enabled), [play]);
  const redeem = useCallback((enabled = true) => play('redeem', enabled), [play]);
  const redeemSuccess = useCallback((enabled = true) => play('redeemSuccess', enabled), [play]);
  const purchaseSuccess = useCallback((enabled = true) => play('purchaseSuccess', enabled), [play]);
  const reward = useCallback((enabled = true) => play('reward', enabled), [play]);
  const error = useCallback((enabled = true) => play('error', enabled), [play]);
  const petPlay = useCallback((enabled = true) => play('petPlay', enabled), [play]);
  const petClean = useCallback((enabled = true) => play('petClean', enabled), [play]);
  const transition = useCallback((enabled = true) => play('transition', enabled), [play]);
  const cardDraw = useCallback((enabled = true) => play('cardDraw', enabled), [play]);
  const cardReveal = useCallback((enabled = true) => play('cardReveal', enabled), [play]);

  // Tiny synthesized cat-like calls: a rounded pitch glide with a soft second harmonic.
  const catMeow = useCallback((enabled = true, mood = 'happy') => {
    if (mutedRef.current || !enabled) return;
    try {
      const start = mood === 'sad' ? 430 : 610;
      const slide = mood === 'sad' ? -145 : 115;
      zzfx(0.48, 0.01, start, 0.008, 0.075, 0.19, 1, 1.35, slide, 0, 0, 0, 0, 0.015, 0.12, 0, 0.025, 0.55, 0.035);
      const timer = window.setTimeout(() => {
        if (!mutedRef.current) zzfx(0.2, 0, start * 2.01, 0.002, 0.025, 0.08, 1, 1.4, slide * 0.35);
      }, 28);
      timers.current.push(timer);
    } catch (error) { console.warn('[petgame] Cat meow SFX failed.', error); }
  }, []);
  const catPurr = useCallback((enabled = true) => {
    if (mutedRef.current || !enabled) return;
    try {
      zzfx(0.28, 0.02, 145, 0.006, 0.055, 0.16, 1, 1.25, 8, 0, 0, 0, 0.035, 0.06, 0.1, 0, 0.018, 0.55, 0.04);
      const timer = window.setTimeout(() => {
        if (!mutedRef.current) zzfx(0.22, 0.02, 172, 0.004, 0.05, 0.14, 1, 1.2, -5, 0, 0, 0, 0.03, 0.05, 0.08);
      }, 95);
      timers.current.push(timer);
    } catch (error) { console.warn('[petgame] Cat purr SFX failed.', error); }
  }, []);
  const catChirp = useCallback((enabled = true) => {
    if (mutedRef.current || !enabled) return;
    try {
      zzfx(0.4, 0.01, 790, 0.003, 0.035, 0.1, 1, 1.5, 90);
      const timer = window.setTimeout(() => {
        if (!mutedRef.current) zzfx(0.27, 0.01, 980, 0.002, 0.025, 0.075, 1, 1.55, -35);
      }, 65);
      timers.current.push(timer);
    } catch (error) { console.warn('[petgame] Cat chirp SFX failed.', error); }
  }, []);
  const catMood = useCallback((mood, enabled = true) => {
    if (mood === 'happy') catMeow(enabled, 'happy');
    else if (mood === 'sad') catMeow(enabled, 'sad');
    else catPurr(enabled);
  }, [catMeow, catPurr]);

  const levelUp = useCallback((enabled = true) => {
    if (mutedRef.current || !enabled) return;
    [440, 554.37, 659.25, 880].forEach((frequency, index) => {
      const timer = window.setTimeout(() => {
        if (!mutedRef.current) {
          try { zzfx(0.62, 0, frequency, .002, .035, .12, 1, 1.65, 1); }
          catch (error) { console.warn('[petgame] Level-up SFX failed.', error); }
        }
      }, index * 90);
      timers.current.push(timer);
    });
  }, []);

  return {
    isMuted, setMuted, toggleMute, clockIn, feedPet, levelUp, warning, click,
    select, drawer, itemPreview, redeem, redeemSuccess, purchaseSuccess, reward,
    error, petPlay, petClean, transition, cardDraw, cardReveal, catMeow, catPurr,
    catChirp, catMood,
  };
}
