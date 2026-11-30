import React, { useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { Badge, Button } from '../components/ui.jsx'
import ProfileAvatar from '../components/ProfileAvatar.jsx'
import { applicantProfileHref } from '../navigation.js'
import { FormField, ValidatedForm } from '../components/ValidatedForm.jsx'
import ApplicantProfile from './ApplicantProfile.jsx'
import ApplicationChat from '../components/ApplicationChat.jsx'

export default function ApplicationsPage({ data, busy, onContact, onAccept, onReject }) {
  const [contact, setContact] = useState(null)
  const [chat, setChat] = useState(null)
  const [params, setParams] = useSearchParams()
  const missionId = params.get('mission')
  const studentId = params.get('etudiant')
  const missions = data.missions.filter(mission => data.applications.some(application => application.missionId === mission.id))

  if (/^\d+$/.test(missionId ?? '') && /^\d+$/.test(studentId ?? '')) {
    const fromWork = params.get('retour') === 'missions'
    return <ApplicantProfile path={`missions/${missionId}/applications/${studentId}/profile`}
      backHref={fromWork ? '#missions-en-cours' : undefined} onBack={() => setParams({})} />
  }
  if (!missions.length) return <p className="panel empty">Aucune candidature reçue pour le moment.</p>

  return <div className="cards">{missions.map(mission => (
    <article className="panel" key={mission.id}>
      <h2>{mission.title}</h2>
      <ul className="application-list">{data.applications.filter(application => application.missionId === mission.id).map(application => {
        const key = `${mission.id}-${application.studentId}`
        const profilePath = `missions/${mission.id}/applications/${application.studentId}/profile`
        return <li key={key}>
          <ProfileAvatar name={application.name} href={applicantProfileHref(mission.id, application.studentId)}
            photoUrl={Number(application.has_photo) ? `/api/v1/${profilePath}/photo` : undefined} />
          <strong>{application.name}</strong>
          <Badge tone={application.status === 'accepted' ? 'success' : application.status === 'rejected' ? 'error' : 'info'}>
            {{ accepted: 'Acceptée', not_selected: 'Non retenue', rejected: 'Refusée' }[application.status] ?? 'Reçue'}
          </Badge>
          {mission.status === 'published' && (application.status ?? 'submitted') === 'submitted' && <>
          <Button disabled={busy} onClick={() => {
            if (window.confirm(`Accepter la candidature de ${application.name} ? La mission sera indiquée comme occupée.`)) {
              onAccept(mission.id, application.studentId)
            }
          }}>Accepter la candidature</Button>
          <Button variant="danger" disabled={busy} onClick={() => {
            if (window.confirm(`Refuser la candidature de ${application.name} ?`)) onReject(mission.id, application.studentId)
          }}>Refuser la candidature</Button>
          </>}
          <Button variant="outline" aria-expanded={chat === key} onClick={() => {
            setChat(chat === key ? null : key)
            setContact(null)
          }}>Contacter</Button>
          <Button variant="outline" disabled={busy} aria-expanded={contact === key}
            onClick={() => {
              setContact(contact === key ? null : key)
              setChat(null)
            }}>Contacter par e-mail</Button>
          {chat === key && <ApplicationChat missionId={mission.id} studentId={application.studentId} participant={application.name} onClose={() => setChat(null)} />}
          {application.message && <p className="application-message mission-description">{application.message}</p>}
          {contact === key && <ValidatedForm className="application-message" onSubmit={async (event, showErrors) => {
            event.preventDefault()
            const message = new FormData(event.currentTarget).get('message')
            if (await onContact(mission.id, application.studentId, message, showErrors)) setContact(null)
          }}>
            <FormField label={`Message pour ${application.name}`}>
              <textarea name="message" rows={4} required maxLength={2000} />
            </FormField>
            <div className="form-actions mission-edit-actions">
              <Button type="submit" disabled={busy}>Envoyer par e-mail</Button>
              <Button variant="outline" disabled={busy} onClick={() => setContact(null)}>Annuler</Button>
              {application.contact_email && (
                <Button variant="outline" href={`mailto:${encodeURIComponent(application.contact_email).replace('%40', '@')}?subject=${encodeURIComponent(`StageLik · ${mission.title}`)}`}>
                  Ouvrir dans ma messagerie
                </Button>
              )}
            </div>
          </ValidatedForm>}
        </li>
      })}</ul>
    </article>
  ))}</div>
}
