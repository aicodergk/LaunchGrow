import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, CheckCircle2, Globe, MapPin, UserPlus } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { LoadingState } from '@/components/common/LoadingState';
import { communityService, type MakerProfile } from '@/services/communityService';

export function MakerProfilePage() {
  const { username = '' } = useParams();
  const [profile, setProfile] = useState<MakerProfile | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    setIsLoading(true);
    communityService
      .getMakerProfile(username)
      .then(setProfile)
      .finally(() => setIsLoading(false));
  }, [username]);

  const handleFollow = async () => {
    if (!profile) return;
    const res = await communityService.toggleFollow(profile.id);
    setProfile({
      ...profile,
      is_following: res.following,
      followers_count: res.followers_count,
    });
  };

  if (isLoading) {
    return (
      <div className="container py-10">
        <LoadingState rows={2} />
      </div>
    );
  }

  if (!profile) {
    return (
      <div className="container py-10">
        <p className="text-sm text-muted-foreground">Maker profile not found.</p>
      </div>
    );
  }

  return (
    <div className="container py-10">
      <Link
        to="/community"
        className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
      >
        <ArrowLeft className="h-4 w-4" />
        Back to community
      </Link>

      <Card className="mt-6">
        <CardContent className="flex flex-col gap-6 p-6 sm:flex-row sm:items-start sm:justify-between">
          <div className="flex items-start gap-4">
            <div className="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border border-border bg-secondary text-lg font-semibold text-navy-800">
              {profile.name.slice(0, 2).toUpperCase()}
            </div>
            <div>
              <div className="flex flex-wrap items-center gap-2">
                <h1 className="text-xl font-semibold text-navy-900">{profile.name}</h1>
                {Boolean(profile.is_verified) && (
                  <Badge variant="accent" className="gap-1">
                    <CheckCircle2 className="h-3 w-3" />
                    Verified maker
                  </Badge>
                )}
              </div>
              <p className="text-sm text-muted-foreground">@{profile.username}</p>
              {profile.headline && <p className="mt-2 text-sm font-medium">{profile.headline}</p>}
              {profile.bio && (
                <p className="mt-1 max-w-xl text-sm text-muted-foreground">{profile.bio}</p>
              )}
              <div className="mt-3 flex flex-wrap items-center gap-4 text-xs text-muted-foreground">
                {profile.location && (
                  <span className="inline-flex items-center gap-1">
                    <MapPin className="h-3.5 w-3.5" />
                    {profile.location}
                  </span>
                )}
                {profile.website_url && (
                  <a
                    href={profile.website_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1 text-indigo-700 hover:underline"
                  >
                    <Globe className="h-3.5 w-3.5" />
                    Website
                  </a>
                )}
                <span>{profile.products_launched_count} products launched</span>
                <span>{profile.followers_count} followers</span>
              </div>
            </div>
          </div>

          <Button
            variant={profile.is_following ? 'outline' : 'default'}
            size="sm"
            onClick={handleFollow}
          >
            <UserPlus className="h-4 w-4" />
            {profile.is_following ? 'Following' : 'Follow'}
          </Button>
        </CardContent>
      </Card>
    </div>
  );
}
