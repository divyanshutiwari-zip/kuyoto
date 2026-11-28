/**
 * One place for "get my location" so every button behaves the same and tells the person *why* it failed:
 *  - insecure: the site is opened on http:// (browsers only give location on https:// or localhost)
 *  - denied: permission blocked → how to allow
 *  - unavailable / timeout: no GPS/Wi-Fi fix (desktop PCs) → retries once with low accuracy, then asks to pick the city
 */
export type GeoFail = 'unsupported' | 'insecure' | 'denied' | 'unavailable' | 'timeout';
export type Pos = { lat: number; lng: number; accuracy: number };

const once = (high: boolean, timeout: number) => new Promise<Pos>((ok, bad) => {
  navigator.geolocation.getCurrentPosition(
    (p) => ok({ lat: p.coords.latitude, lng: p.coords.longitude, accuracy: Math.round(p.coords.accuracy || 0) }),
    (e) => bad(e.code === 1 ? 'denied' : e.code === 2 ? 'unavailable' : 'timeout'),
    { enableHighAccuracy: high, timeout, maximumAge: high ? 0 : 10 * 60 * 1000 },
  );
});

export async function getPosition(high = false): Promise<Pos> {
  if (typeof window === 'undefined' || !('geolocation' in navigator)) throw 'unsupported' as GeoFail;
  if (!window.isSecureContext) throw 'insecure' as GeoFail;
  try {
    return await once(high, high ? 15000 : 10000);
  } catch (e) {
    if (e === 'denied') throw e;
    return await once(false, 20000); // second try: Wi-Fi/IP based, longer wait
  }
}

export function geoMessage(t: (k: string, f: string) => string, why: unknown, fallback: 'city' | 'address' = 'city'): string {
  const tail = fallback === 'city' ? t('geo.pick_city_tail', 'Pick your city below instead.') : t('geo.type_address_tail', 'Type the address instead.');
  switch (why) {
    case 'insecure': return t('geo.insecure', 'Location works only on the secure (https://) site.') + ' ' + tail;
    case 'denied': return t('geo.denied2', 'Location permission is blocked. Tap the lock icon next to the web address → Location → Allow, then try again.') + ' ' + tail;
    case 'unsupported': return t('geo.unsupported2', 'This device can’t share location.') + ' ' + tail;
    default: return t('geo.nofix', 'Couldn’t find your location (turn on GPS / Wi-Fi).') + ' ' + tail;
  }
}
