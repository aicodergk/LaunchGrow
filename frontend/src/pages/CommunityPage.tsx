import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Bookmark, Flag, Heart, Layers, MessageSquare, Plus, Send } from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { LoadingState } from '@/components/common/LoadingState';
import {
  communityService,
  type CollectionItem,
  type CommentItem,
  type Discussion,
} from '@/services/communityService';
import { cn } from '@/lib/utils';

const TOPICS = ['all', 'launch-strategy', 'build-in-public', 'feedback', 'general'];

export function CommunityPage() {
  const [topic, setTopic] = useState('all');
  const [discussions, setDiscussions] = useState<Discussion[]>([]);
  const [collections, setCollections] = useState<CollectionItem[]>([]);
  const [expandedId, setExpandedId] = useState<number | null>(null);
  const [comments, setComments] = useState<Record<number, CommentItem[]>>({});
  const [replyText, setReplyText] = useState('');
  const [isLoading, setIsLoading] = useState(true);

  // New discussion state
  const [showNew, setShowNew] = useState(false);
  const [newTitle, setNewTitle] = useState('');
  const [newBody, setNewBody] = useState('');
  const [newTopic, setNewTopic] = useState('general');

  // New collection state
  const [collectionName, setCollectionName] = useState('');
  const [reportedId, setReportedId] = useState<number | null>(null);

  const load = async (activeTopic: string) => {
    setIsLoading(true);
    try {
      const [disc, cols] = await Promise.all([
        communityService.listDiscussions(activeTopic === 'all' ? undefined : activeTopic),
        communityService.listCollections(),
      ]);
      setDiscussions(disc);
      setCollections(cols);
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    void load(topic);
  }, [topic]);

  const toggleThread = async (discussionId: number) => {
    if (expandedId === discussionId) {
      setExpandedId(null);
      return;
    }
    setExpandedId(discussionId);
    const list = await communityService.listComments('discussion', discussionId);
    setComments((prev) => ({ ...prev, [discussionId]: list }));
  };

  const handleLike = async (discussionId: number) => {
    const res = await communityService.toggleLike('discussion', discussionId);
    setDiscussions((prev) =>
      prev.map((d) =>
        d.id === discussionId ? { ...d, is_liked: res.liked, likes_count: res.likes_count } : d
      )
    );
  };

  const handleBookmark = async (discussionId: number) => {
    const res = await communityService.toggleBookmark('discussion', discussionId);
    setDiscussions((prev) =>
      prev.map((d) => (d.id === discussionId ? { ...d, is_bookmarked: res.bookmarked } : d))
    );
  };

  const handleReport = async (discussionId: number) => {
    await communityService.submitReport({
      entity_type: 'discussion',
      entity_id: discussionId,
      reason: 'spam',
    });
    setReportedId(discussionId);
  };

  const handleCreatePost = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newTitle.trim() || !newBody.trim()) return;
    await communityService.createDiscussion({
      title: newTitle.trim(),
      body: newBody.trim(),
      topic: newTopic,
    });
    setNewTitle('');
    setNewBody('');
    setShowNew(false);
    await load(topic);
  };

  const handleReply = async (discussionId: number) => {
    if (!replyText.trim()) return;
    await communityService.createComment({
      entity_type: 'discussion',
      entity_id: discussionId,
      body: replyText.trim(),
    });
    const list = await communityService.listComments('discussion', discussionId);
    setComments((prev) => ({ ...prev, [discussionId]: list }));
    setDiscussions((prev) =>
      prev.map((d) => (d.id === discussionId ? { ...d, comments_count: d.comments_count + 1 } : d))
    );
    setReplyText('');
  };

  const handleCreateCollection = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!collectionName.trim()) return;
    await communityService.createCollection(collectionName.trim());
    setCollectionName('');
    setCollections(await communityService.listCollections());
  };

  return (
    <div className="container py-10">
      <PageHeader
        title="Community feed"
        description="Follow maker discussions, share build-in-public milestones, and curate SaaS collections."
        action={
          <Button onClick={() => setShowNew((v) => !v)}>
            <Plus className="h-4 w-4" />
            New discussion
          </Button>
        }
      />

      <div className="mt-6 grid gap-8 lg:grid-cols-12">
        <div className="space-y-4 lg:col-span-8">
          <div className="flex flex-wrap gap-1.5">
            {TOPICS.map((t) => (
              <button
                key={t}
                type="button"
                onClick={() => setTopic(t)}
                className={cn(
                  'rounded-md border px-3 py-1.5 text-xs font-medium capitalize transition-colors',
                  topic === t
                    ? 'border-navy-800 bg-navy-800 text-white'
                    : 'border-border bg-background text-muted-foreground hover:text-foreground'
                )}
              >
                {t.replace('-', ' ')}
              </button>
            ))}
          </div>

          {showNew && (
            <Card>
              <CardHeader>
                <CardTitle>Start a discussion</CardTitle>
              </CardHeader>
              <CardContent>
                <form onSubmit={handleCreatePost} className="space-y-3">
                  <Input
                    value={newTitle}
                    onChange={(e) => setNewTitle(e.target.value)}
                    placeholder="Discussion title"
                    required
                  />
                  <select
                    value={newTopic}
                    onChange={(e) => setNewTopic(e.target.value)}
                    className="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
                  >
                    {TOPICS.filter((t) => t !== 'all').map((t) => (
                      <option key={t} value={t}>
                        {t.replace('-', ' ')}
                      </option>
                    ))}
                  </select>
                  <textarea
                    rows={3}
                    value={newBody}
                    onChange={(e) => setNewBody(e.target.value)}
                    placeholder="Share context, questions, or lessons learned..."
                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    required
                  />
                  <div className="flex gap-2">
                    <Button type="submit" size="sm">Post discussion</Button>
                    <Button type="button" variant="ghost" size="sm" onClick={() => setShowNew(false)}>
                      Cancel
                    </Button>
                  </div>
                </form>
              </CardContent>
            </Card>
          )}

          {isLoading ? (
            <LoadingState rows={3} />
          ) : (
            discussions.map((d) => (
              <Card key={d.id}>
                <CardContent className="p-5">
                  <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    <Badge variant="accent" className="capitalize">
                      {d.topic.replace('-', ' ')}
                    </Badge>
                    <span>
                      Posted by{' '}
                      <Link
                        to={`/makers/${d.author_username}`}
                        className="font-medium text-foreground hover:underline"
                      >
                        {d.author_name}
                      </Link>
                    </span>
                  </div>
                  <h2 className="mt-2 text-base font-semibold text-navy-900">{d.title}</h2>
                  <p className="mt-1.5 text-sm leading-relaxed text-muted-foreground">{d.body}</p>

                  <div className="mt-4 flex flex-wrap items-center gap-4 border-t border-border pt-3 text-xs text-muted-foreground">
                    <button
                      type="button"
                      onClick={() => handleLike(d.id)}
                      className={cn(
                        'inline-flex items-center gap-1 font-medium hover:text-foreground',
                        d.is_liked && 'text-indigo-700'
                      )}
                    >
                      <Heart className={cn('h-3.5 w-3.5', d.is_liked && 'fill-indigo-600')} />
                      {d.likes_count}
                    </button>
                    <button
                      type="button"
                      onClick={() => toggleThread(d.id)}
                      className="inline-flex items-center gap-1 font-medium hover:text-foreground"
                    >
                      <MessageSquare className="h-3.5 w-3.5" />
                      {d.comments_count} replies
                    </button>
                    <button
                      type="button"
                      onClick={() => handleBookmark(d.id)}
                      className={cn(
                        'inline-flex items-center gap-1 font-medium hover:text-foreground',
                        d.is_bookmarked && 'text-indigo-700'
                      )}
                    >
                      <Bookmark className={cn('h-3.5 w-3.5', d.is_bookmarked && 'fill-indigo-600')} />
                      Save
                    </button>
                    <button
                      type="button"
                      onClick={() => handleReport(d.id)}
                      className="ml-auto inline-flex items-center gap-1 hover:text-destructive"
                    >
                      <Flag className="h-3.5 w-3.5" />
                      {reportedId === d.id ? 'Reported' : 'Report'}
                    </button>
                  </div>

                  {expandedId === d.id && (
                    <div className="mt-4 space-y-3 rounded-md border border-border bg-secondary/25 p-4">
                      {(comments[d.id] ?? []).map((c) => (
                        <div
                          key={c.id}
                          className={cn(
                            'rounded-md border border-border bg-background p-3 text-sm',
                            c.parent_id && 'ml-5'
                          )}
                        >
                          <p className="text-foreground">{c.body}</p>
                          <p className="mt-1 text-xs text-muted-foreground">{c.author_name}</p>
                        </div>
                      ))}
                      <div className="flex gap-2">
                        <Input
                          value={replyText}
                          onChange={(e) => setReplyText(e.target.value)}
                          placeholder="Write a reply..."
                        />
                        <Button size="sm" onClick={() => handleReply(d.id)}>
                          <Send className="h-3.5 w-3.5" />
                        </Button>
                      </div>
                    </div>
                  )}
                </CardContent>
              </Card>
            ))
          )}
        </div>

        {/* Collections Sidebar */}
        <aside className="space-y-6 lg:col-span-4">
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center gap-2 text-sm">
                <Layers className="h-4 w-4 text-indigo-600" />
                Product collections
              </CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              {collections.map((col) => (
                <div key={col.id} className="rounded-md border border-border p-3">
                  <div className="flex items-center justify-between">
                    <h3 className="text-sm font-semibold text-navy-900">{col.name}</h3>
                    <Badge variant="outline">{col.items_count}</Badge>
                  </div>
                  {col.description && (
                    <p className="mt-1 text-xs text-muted-foreground">{col.description}</p>
                  )}
                  <p className="mt-1.5 text-[11px] text-muted-foreground">
                    Curated by {col.curator_name}
                  </p>
                </div>
              ))}

              <form onSubmit={handleCreateCollection} className="flex gap-2 border-t border-border pt-3">
                <Input
                  value={collectionName}
                  onChange={(e) => setCollectionName(e.target.value)}
                  placeholder="New collection name"
                />
                <Button type="submit" size="sm" variant="outline">
                  Add
                </Button>
              </form>
            </CardContent>
          </Card>
        </aside>
      </div>
    </div>
  );
}
