import React from 'react'
import { useSearchParams } from 'react-router-dom'
import ApplicationChat from '../components/ApplicationChat.jsx'
import ProfileAvatar from '../components/ProfileAvatar.jsx'
import { Button, Notice } from '../components/ui.jsx'
import { companyProfileHref, conversationHref } from '../navigation.js'

export default function MessagesPage({ account, data, unread = [] }) {
  const [params, setParams] = useSearchParams()
  const company = account.role === 'company'
  const unreadByPeer = new Map(unread.map(item => [item.peer_id, item.count]))
  const grouped = new Map()
  for (const application of data.applications) {
    const studentId = company ? application.studentId : account.id
    const key = company ? studentId : application.companyId ?? application.missionId
    const existing = grouped.get(key)
    if (existing) {
      existing.missionIds.push(application.missionId)
      continue
    }
    const mission = data.missions.find(item => item.id === application.missionId)
    const employer = data.companies?.find(item => item.id === application.companyId)
    const candidatePath = `missions/${application.missionId}/applications/${studentId}/profile`
    grouped.set(key, {
      key,
      unread: unreadByPeer.get(Number(key)) ?? 0,
      missionIds: [application.missionId],
      missionId: application.missionId,
      studentId,
      title: mission?.title ?? application.title,
      name: company ? application.name : application.company ?? 'Entreprise',
      photoUrl: company && Number(application.has_photo) ? `/api/v1/${candidatePath}/photo` : employer?.photo_url,
      profileHref: company
        ? `#candidatures?mission=${application.missionId}&etudiant=${studentId}&retour=messages`
        : employer && companyProfileHref(employer.id),
    })
  }
  const conversations = [...grouped.values()]
  const selected = conversations.find(item => String(item.studentId) === params.get('etudiant') &&
    item.missionIds.some(id => String(id) === params.get('mission')))

  if (!account.email_verified_at || (company && account.status !== 'verified')) {
    return <Notice>Confirmez votre adresse e-mail{company && ' et faites vérifier votre entreprise'} pour utiliser la messagerie.</Notice>
  }
  if (!conversations.length) return <p className="panel empty">Aucune conversation pour le moment.</p>

  return <div className="messages-layout">
    <section className="panel" aria-label="Conversations">
      <h2>Conversations</h2>
      <ul className="message-thread-list">
        {conversations.map(item => <li key={item.key}>
          <ProfileAvatar name={item.name} photoUrl={item.photoUrl} href={item.profileHref} />
          <Button variant="ghost" href={conversationHref(item.missionId, item.studentId)} aria-current={selected === item ? 'true' : undefined}>
            <strong>{item.name}</strong><small>{item.missionIds.length === 1 ? item.title : `${item.missionIds.length} projets liés`}</small>
            {item.unread > 0 && <span className="message-unread" role="img"
              aria-label={item.unread === 1 ? '1 message non lu' : `${item.unread} messages non lus`}>{item.unread}</span>}
          </Button>
        </li>)}
      </ul>
    </section>
    {selected ? <ApplicationChat key={selected.key} missionId={selected.missionId} studentId={selected.studentId}
      participant={selected.name} onClose={() => setParams({})} /> :
      <p className="panel empty">Sélectionnez une conversation.</p>}
  </div>
}
