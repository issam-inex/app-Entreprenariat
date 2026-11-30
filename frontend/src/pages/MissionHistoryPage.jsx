import React, { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Button, Notice, Skeleton } from '../components/ui.jsx'
import { request } from '../services/api.js'

const labels = {
  created: 'Mission créée', updated: 'Mission modifiée', published: 'Mission publiée',
  hidden: 'Mission masquée', shown: 'Mission réaffichée', deleted: 'Mission supprimée', archived: 'Mission terminée archivée',
  application_received: 'Candidature reçue', application_updated: 'Candidature modifiée', application_withdrawn: 'Candidature retirée',
  application_accepted: 'Candidature acceptée', application_rejected: 'Candidature refusée',
  released: 'Mission libérée', student_contacted: 'Étudiant contacté',
  delivery_submitted: 'Livrable soumis', delivery_replaced: 'Nouvelle version déposée',
  correction_requested: 'Correction demandée', completed: 'Livrable validé et mission terminée',
  student_rated: 'Note de l’étudiant enregistrée',
}
const calendar = new Intl.DateTimeFormat('fr-MA', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Africa/Casablanca' })

export default function MissionHistoryPage({ accountId }) {
  const [page, setPage] = useState(1)
  const history = useQuery({
    queryKey: ['mission-history', accountId, page],
    queryFn: () => request(`missions/history?page=${page}`),
    retry: false,
  })

  if (history.isPending) return <Skeleton label="Chargement de l’historique…" />
  if (history.isError) return <Notice tone="error">{history.error.message}</Notice>
  if (!history.data.data.length) return <p className="panel empty">Aucune opération enregistrée depuis l’ajout de l’historique.</p>

  return <div className="cards">
    <ol className="application-list cards" aria-label="Opérations sur les missions">
      {history.data.data.map(operation => {
        const time = operation.created_at.replace(' ', 'T') + 'Z'
        return <li className="panel" key={operation.id}>
          <strong>{labels[operation.action]}</strong>
          <span>{operation.mission_title}</span>
          <small>{operation.actor_role === 'company' ? 'Entreprise' : 'Étudiant'} · <time dateTime={time}>{calendar.format(new Date(time))}</time></small>
        </li>
      })}
    </ol>
    {history.data.last_page > 1 && <div className="mission-edit-actions">
      <Button variant="outline" disabled={page === 1} onClick={() => setPage(page - 1)}>Page précédente</Button>
      <span>Page {page} sur {history.data.last_page}</span>
      <Button variant="outline" disabled={page === history.data.last_page} onClick={() => setPage(page + 1)}>Page suivante</Button>
    </div>}
  </div>
}
