import { CATEGORY_EMOJI } from './constants'

export function categoryLabel(categories, slug, language, translate) {
  const matched = categories.find((category) => category.slug === slug)

  if (matched) {
    return language === 'bn'
      ? matched.name_bn || matched.name_en
      : matched.name_en || matched.name_bn
  }

  return translate(`categories.${slug}`, { defaultValue: slug })
}

export function categoryEmoji(categories, slug, fallback = '📦') {
  const matched = categories.find((category) => category.slug === slug)

  return matched?.emoji || CATEGORY_EMOJI[slug] || fallback
}
