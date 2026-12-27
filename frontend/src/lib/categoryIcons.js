import {
  LuBath,
  LuBed,
  LuClock,
  LuCoffee,
  LuCookingPot,
  LuFlame,
  LuFlower2,
  LuGift,
  LuImage,
  LuLamp,
  LuPackage,
  LuSofa,
  LuSparkles,
  LuUtensils,
} from 'react-icons/lu'

// The icons staff can choose for a category (same keys as Category::ICONS in the backend).
// `art` is the drawing shown when one of its products has no photo.
export const CATEGORY_ICONS = {
  sparkles: { icon: LuSparkles },
  lamp: { icon: LuLamp, art: { shape: 'vase', palette: 'gold' } },
  pot: { icon: LuCookingPot, art: { shape: 'jar', palette: 'ivory' } },
  gift: { icon: LuGift, art: { shape: 'gift', palette: 'rose' } },
  utensils: { icon: LuUtensils, art: { shape: 'plate', palette: 'ivory' } },
  cup: { icon: LuCoffee, art: { shape: 'mug', palette: 'ivory' } },
  sofa: { icon: LuSofa },
  bed: { icon: LuBed },
  bath: { icon: LuBath },
  flower: { icon: LuFlower2, art: { shape: 'vase', palette: 'rose' } },
  candle: { icon: LuFlame, art: { shape: 'candle', palette: 'amber' } },
  picture: { icon: LuImage },
  clock: { icon: LuClock },
  box: { icon: LuPackage },
}

export const categoryArt = (key) => CATEGORY_ICONS[key]?.art
