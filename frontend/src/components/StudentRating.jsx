import React, { useState } from 'react'
import { Button } from './ui.jsx'

const scores = [1, 2, 3, 4, 5]
const format = new Intl.NumberFormat('fr-MA', { maximumFractionDigits: 1 })

export function StudentRatingSummary({ rating }) {
  if (!rating?.count) return <p className="empty">Aucun avis pour le moment.</p>

  return <div className="student-rating-summary">
    <span className="rating-stars" aria-hidden="true">
      ★★★★★<span style={{ width: `${rating.average * 20}%` }}>★★★★★</span>
    </span>
    <strong>{format.format(rating.average)}/5</strong>
    <span>{rating.count} avis</span>
    {rating.company_count > 0 && <span>· {rating.company_count} {rating.company_count === 1 ? 'entreprise' : 'entreprises'}</span>}
  </div>
}

export function StudentRatingForm({ score, busy, onRate }) {
  const [value, setValue] = useState(Number(score) || 0)

  return <form className="form-actions" onSubmit={event => {
    event.preventDefault()
    if (value && !busy) onRate(value)
  }}>
    <fieldset className="account-options student-rating-field">
      <legend>Noter l’étudiant</legend>
      {scores.map(star => <label key={star} className="rating-choice">
        <input type="radio" name="score" value={star} checked={value === star}
          onChange={() => setValue(star)} disabled={busy} aria-label={`${star} ${star === 1 ? 'étoile' : 'étoiles'}`} />
        <span aria-hidden="true" data-filled={value >= star}>★</span>
      </label>)}
    </fieldset>
    <Button className="form-actions" type="submit" disabled={busy || !value || Number(score) === value}>
      {score ? 'Modifier la note' : 'Enregistrer la note'}
    </Button>
  </form>
}
