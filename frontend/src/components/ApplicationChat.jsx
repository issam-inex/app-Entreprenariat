import React, { useEffect, useRef, useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Notice, Skeleton } from './ui.jsx'
import { request } from '../services/api.js'

const clock = new Intl.DateTimeFormat('fr-MA', { dateStyle: 'short', timeStyle: 'short', timeZone: 'Africa/Casablanca' })

export default function ApplicationChat({ missionId, studentId, participant, onClose }) {
  const path = `missions/${missionId}/applications/${studentId}/messages`
  const cache = useQueryClient()
  const [before, setBefore] = useState(null)
  const [body, setBody] = useState('')
  const [sending, setSending] = useState(false)
  const [error, setError] = useState('')
  const log = useRef(null)
  const acknowledged = useRef(null)
  const [visible, setVisible] = useState(() => document.visibilityState === 'visible')
  const thread = useQuery({
    queryKey: ['application-messages', missionId, studentId, before],
    queryFn: () => request(before ? `${path}?before=${before}` : path),
    refetchInterval: before ? false : 5000,
    gcTime: 0,
    retry: false,
  })
  const newest = thread.data?.messages[0]?.id
  const unread = thread.data?.messages.find(message => !message.mine && message.read === false)?.id

  useEffect(() => {
    const updateVisibility = () => setVisible(document.visibilityState === 'visible')
    document.addEventListener('visibilitychange', updateVisibility)
    return () => document.removeEventListener('visibilitychange', updateVisibility)
  }, [])

  useEffect(() => {
    if (before || !visible || !unread || acknowledged.current === unread) return
    acknowledged.current = unread
    request(`${path}/read`, 'POST', { through_id: unread })
      .then(() => cache.invalidateQueries({ queryKey: ['message-unread'] }))
      .catch(() => {
        if (acknowledged.current === unread) acknowledged.current = null
      })
  }, [before, cache, path, thread.dataUpdatedAt, unread, visible])

  useEffect(() => {
    if (log.current) log.current.scrollTop = log.current.scrollHeight
  }, [newest, before])

  async function send(event) {
    event.preventDefault()
    if (!body.trim() || sending) return
    setSending(true)
    setError('')
    try {
      await request(path, 'POST', { body: body.trim() })
      setBody('')
      await thread.refetch()
    } catch (failure) {
      setError(failure.fields?.body?.[0] ?? failure.message)
    } finally {
      setSending(false)
    }
  }

  return <section className="application-chat" aria-label={`Conversation avec ${participant}`}>
    <header className="mission-header">
      <h3>Conversation avec {participant}</h3>
      <Button variant="ghost" onClick={onClose}>Fermer la messagerie</Button>
    </header>
    {thread.isPending && <Skeleton label="Chargement de la conversation…" />}
    {thread.isError && <Notice tone="error">{thread.error.message}</Notice>}
    {thread.data && !thread.isError && <>
      {(before || thread.data.before) && <div className="mission-edit-actions">
        {thread.data.before && <Button variant="ghost" onClick={() => setBefore(thread.data.before)}>Messages précédents</Button>}
        {before && <Button variant="ghost" onClick={() => setBefore(null)}>Messages récents</Button>}
      </div>}
      <div ref={log} role="log" aria-label="Messages" className="application-chat-log" tabIndex={0}>
        {!thread.data.messages.length && <p className="empty">Aucun message pour le moment.</p>}
        {[...thread.data.messages].reverse().map(message => <article className="chat-message" data-mine={message.mine} key={message.id}>
          <p>{message.body}</p>
          <small>{message.mine ? 'Vous' : participant} · <time dateTime={message.created_at}>{clock.format(new Date(message.created_at))}</time>
            {message.mine && <span className="message-receipt" data-read={message.read}>
              {' · '}<span aria-hidden="true">{message.read ? '✓✓' : '✓'}</span>{' '}{message.read ? 'Lu' : 'Envoyé'}
            </span>}
          </small>
        </article>)}
      </div>
      {thread.data.read_only && <p className="empty">Conversation archivée, en lecture seule.</p>}
      {!thread.data.read_only && !before && <form className="auth-fields" onSubmit={send}>
        <label className="field">Votre message
          <textarea rows={3} maxLength={2000} value={body} required disabled={sending} onChange={event => setBody(event.target.value)} />
        </label>
        {error && <Notice tone="error">{error}</Notice>}
        <div><Button type="submit" disabled={sending || !body.trim()}>Envoyer</Button></div>
      </form>}
    </>}
  </section>
}
