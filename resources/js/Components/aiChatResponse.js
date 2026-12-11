export const uniqueRecommendations = (items) => {
  if (!Array.isArray(items)) return []
  const seen = new Set()
  const recommendations = []
  for (const item of items) {
    const price = Number(item?.price)
    if (!item || item.id == null || seen.has(String(item.id))) continue
    if (typeof item.name !== 'string' || !item.name.trim()) continue
    if (!Number.isFinite(price) || price < 0) continue
    if (typeof item.store_name !== 'string' || !item.store_name.trim()) continue
    if (typeof item.store_slug !== 'string' || !item.store_slug.trim()) continue
    seen.add(String(item.id))
    recommendations.push({ ...item, price })
  }
  return recommendations
}

export const shouldShowMenuCards = (responseType, items) =>
  ['live_menu', 'budget_recommendation'].includes(responseType) && uniqueRecommendations(items).length > 0

export const canStartChatRequest = (message, isLoading) => Boolean(message?.trim()) && !isLoading
