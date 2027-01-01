import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Check, ImagePlus, Plus, Rocket, Trash2, Zap } from 'lucide-react';
import { PageHeader } from '@/components/common/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { categoryService } from '@/services/categoryService';
import { productService } from '@/services/productService';
import type { Category, LaunchOption, PricingModel, Product, Tag } from '@/types';
import { cn } from '@/lib/utils';

const PRICING_OPTIONS: { value: PricingModel; label: string }[] = [
  { value: 'free', label: 'Free' },
  { value: 'freemium', label: 'Freemium' },
  { value: 'paid', label: 'Paid' },
  { value: 'open_source', label: 'Open Source' },
];

const LAUNCH_OPTIONS: {
  value: LaunchOption;
  label: string;
  price: string;
  description: string;
}[] = [
  {
    value: 'free_waitlist',
    label: 'Free Waitlist',
    price: '$0',
    description: 'Standard queue placement reviewed by the LaunchGrow team.',
  },
  {
    value: 'fast_track',
    label: 'Fast Track',
    price: 'Priority',
    description: 'Expedited review and priority launch window placement.',
  },
  {
    value: 'skip_the_line',
    label: 'Skip the Line',
    price: 'Featured',
    description: 'Pick your exact launch date with immediate schedule slot.',
  },
  {
    value: 'relaunch',
    label: 'Relaunch',
    price: 'V2+',
    description: 'Announce a major version, redesign, or milestone update.',
  },
];

export function LaunchpadPage() {
  const navigate = useNavigate();
  const [activeTab, setActiveTab] = useState<'submit' | 'manage'>('submit');
  const [categories, setCategories] = useState<Category[]>([]);
  const [tags, setTags] = useState<Tag[]>([]);
  const [managedProducts, setManagedProducts] = useState<Product[]>([]);

  // Form state
  const [name, setName] = useState('');
  const [tagline, setTagline] = useState('');
  const [description, setDescription] = useState('');
  const [categoryId, setCategoryId] = useState<number>(1);
  const [websiteUrl, setWebsiteUrl] = useState('');
  const [logoUrl, setLogoUrl] = useState('');
  const [pricingModel, setPricingModel] = useState<PricingModel>('freemium');
  const [selectedTags, setSelectedTags] = useState<number[]>([]);
  const [features, setFeatures] = useState<{ title: string; description: string }[]>([
    { title: '', description: '' },
  ]);
  const [screenshotInput, setScreenshotInput] = useState('');
  const [screenshots, setScreenshots] = useState<string[]>([]);
  const [launchOption, setLaunchOption] = useState<LaunchOption>('free_waitlist');
  const [launchDate, setLaunchDate] = useState(() => new Date().toISOString().slice(0, 10));

  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    Promise.all([categoryService.list(), productService.tags(), productService.list()])
      .then(([cats, tagList, prodList]) => {
        setCategories(cats);
        if (cats[0]) setCategoryId(cats[0].id);
        setTags(tagList);
        setManagedProducts(prodList);
      })
      .catch(() => {});
  }, []);

  const toggleTag = (tagId: number) => {
    setSelectedTags((prev) =>
      prev.includes(tagId) ? prev.filter((id) => id !== tagId) : [...prev, tagId]
    );
  };

  const addFeatureRow = () => setFeatures((prev) => [...prev, { title: '', description: '' }]);
  const removeFeatureRow = (idx: number) =>
    setFeatures((prev) => prev.filter((_, i) => i !== idx));

  const addScreenshot = () => {
    const trimmed = screenshotInput.trim();
    if (!trimmed) return;
    if (!trimmed.startsWith('http://') && !trimmed.startsWith('https://')) {
      setError('Screenshot URL must start with http:// or https://');
      return;
    }
    setScreenshots((prev) => [...prev, trimmed]);
    setScreenshotInput('');
    setError(null);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setSuccess(null);

    if (name.trim().length < 2) return setError('Product name must be at least 2 characters.');
    if (tagline.trim().length < 6) return setError('Tagline must be at least 6 characters.');
    if (description.trim().length < 20)
      return setError('Description must be at least 20 characters.');
    if (!websiteUrl.startsWith('http://') && !websiteUrl.startsWith('https://')) {
      return setError('Website URL must be a valid http(s) URL.');
    }

    setSubmitting(true);
    try {
      const created = await productService.submitLaunchpadProduct({
        name: name.trim(),
        tagline: tagline.trim(),
        description: description.trim(),
        category_id: categoryId,
        website_url: websiteUrl.trim(),
        logo_url: logoUrl.trim() || undefined,
        pricing_model: pricingModel,
        tag_ids: selectedTags,
        features: features.filter((f) => f.title.trim() !== ''),
        screenshots,
        launch_option: launchOption,
        launch_date: launchDate,
      });
      setManagedProducts((prev) => [created, ...prev]);
      setSuccess(`"${created.name}" has been submitted with ${launchOption.replace(/_/g, ' ')}.`);
      setTimeout(() => navigate(`/products/${created.slug}`), 900);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unable to submit product.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleDelete = async (id: number) => {
    try {
      await productService.deleteProduct(id);
      setManagedProducts((prev) => prev.filter((p) => p.id !== id));
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to delete product.');
    }
  };

  return (
    <div className="container py-10">
      <PageHeader
        title="Launchpad"
        description="Submit a new SaaS product, configure gallery assets and features, or manage existing launches."
        action={
          <div className="inline-flex rounded-md border border-border bg-secondary/50 p-1">
            <button
              type="button"
              onClick={() => setActiveTab('submit')}
              className={cn(
                'rounded px-3 py-1.5 text-xs font-medium transition-colors',
                activeTab === 'submit'
                  ? 'bg-background text-navy-900 shadow-subtle'
                  : 'text-muted-foreground hover:text-foreground'
              )}
            >
              Submit product
            </button>
            <button
              type="button"
              onClick={() => setActiveTab('manage')}
              className={cn(
                'rounded px-3 py-1.5 text-xs font-medium transition-colors',
                activeTab === 'manage'
                  ? 'bg-background text-navy-900 shadow-subtle'
                  : 'text-muted-foreground hover:text-foreground'
              )}
            >
              Manage ({managedProducts.length})
            </button>
          </div>
        }
      />

      {activeTab === 'submit' ? (
        <form onSubmit={handleSubmit} className="mt-8 grid gap-8 lg:grid-cols-12">
          <div className="space-y-6 lg:col-span-8">
            {error && (
              <div className="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-destructive">
                {error}
              </div>
            )}
            {success && (
              <div className="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {success}
              </div>
            )}

            {/* Core Info */}
            <Card>
              <CardHeader>
                <CardTitle>Product details</CardTitle>
                <CardDescription>Basic information shown on listings and rankings.</CardDescription>
              </CardHeader>
              <CardContent className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                  <div className="space-y-1.5">
                    <label className="text-sm font-medium">Product name</label>
                    <Input
                      value={name}
                      onChange={(e) => setName(e.target.value)}
                      placeholder="Acme Analytics"
                      required
                    />
                  </div>
                  <div className="space-y-1.5">
                    <label className="text-sm font-medium">Category</label>
                    <select
                      value={categoryId}
                      onChange={(e) => setCategoryId(Number(e.target.value))}
                      className="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                      {categories.map((cat) => (
                        <option key={cat.id} value={cat.id}>
                          {cat.name}
                        </option>
                      ))}
                    </select>
                  </div>
                </div>

                <div className="space-y-1.5">
                  <label className="text-sm font-medium">Tagline</label>
                  <Input
                    value={tagline}
                    onChange={(e) => setTagline(e.target.value)}
                    placeholder="Short, clear description of what your SaaS does"
                    required
                  />
                </div>

                <div className="space-y-1.5">
                  <label className="text-sm font-medium">Description</label>
                  <textarea
                    rows={4}
                    value={description}
                    onChange={(e) => setDescription(e.target.value)}
                    placeholder="Explain the problem you solve, who it is for, and what makes it different."
                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    required
                  />
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                  <div className="space-y-1.5">
                    <label className="text-sm font-medium">Website URL</label>
                    <Input
                      type="url"
                      value={websiteUrl}
                      onChange={(e) => setWebsiteUrl(e.target.value)}
                      placeholder="https://yourproduct.com"
                      required
                    />
                  </div>
                  <div className="space-y-1.5">
                    <label className="text-sm font-medium">Logo URL (optional)</label>
                    <Input
                      type="url"
                      value={logoUrl}
                      onChange={(e) => setLogoUrl(e.target.value)}
                      placeholder="https://yourproduct.com/logo.png"
                    />
                  </div>
                </div>

                <div className="space-y-1.5">
                  <label className="text-sm font-medium">Pricing model</label>
                  <div className="flex flex-wrap gap-2">
                    {PRICING_OPTIONS.map((opt) => (
                      <button
                        key={opt.value}
                        type="button"
                        onClick={() => setPricingModel(opt.value)}
                        className={cn(
                          'rounded-md border px-3 py-1.5 text-xs font-medium transition-colors',
                          pricingModel === opt.value
                            ? 'border-navy-800 bg-navy-800 text-white'
                            : 'border-border bg-background text-muted-foreground hover:text-foreground'
                        )}
                      >
                        {opt.label}
                      </button>
                    ))}
                  </div>
                </div>

                <div className="space-y-1.5">
                  <label className="text-sm font-medium">Tags</label>
                  <div className="flex flex-wrap gap-1.5">
                    {tags.map((tag) => {
                      const active = selectedTags.includes(tag.id);
                      return (
                        <button
                          key={tag.id}
                          type="button"
                          onClick={() => toggleTag(tag.id)}
                          className={cn(
                            'inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors',
                            active
                              ? 'border-indigo-300 bg-indigo-50 text-indigo-700'
                              : 'border-border bg-background text-muted-foreground hover:text-foreground'
                          )}
                        >
                          {active && <Check className="h-3 w-3" />}
                          {tag.name}
                        </button>
                      );
                    })}
                  </div>
                </div>
              </CardContent>
            </Card>

            {/* Features */}
            <Card>
              <CardHeader>
                <CardTitle>Key features</CardTitle>
                <CardDescription>Displayed on the product detail and comparison matrix.</CardDescription>
              </CardHeader>
              <CardContent className="space-y-3">
                {features.map((feat, idx) => (
                  <div key={idx} className="flex gap-2">
                    <Input
                      value={feat.title}
                      onChange={(e) => {
                        const copy = [...features];
                        copy[idx].title = e.target.value;
                        setFeatures(copy);
                      }}
                      placeholder="Feature title"
                      className="flex-1"
                    />
                    <Input
                      value={feat.description}
                      onChange={(e) => {
                        const copy = [...features];
                        copy[idx].description = e.target.value;
                        setFeatures(copy);
                      }}
                      placeholder="Short description"
                      className="flex-1"
                    />
                    {features.length > 1 && (
                      <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => removeFeatureRow(idx)}
                        aria-label="Remove feature"
                      >
                        <Trash2 className="h-4 w-4 text-muted-foreground" />
                      </Button>
                    )}
                  </div>
                ))}
                <Button type="button" variant="outline" size="sm" onClick={addFeatureRow}>
                  <Plus className="h-4 w-4" />
                  Add feature
                </Button>
              </CardContent>
            </Card>

            {/* Screenshots / Gallery */}
            <Card>
              <CardHeader>
                <CardTitle>Screenshots &amp; gallery</CardTitle>
                <CardDescription>Add public image URLs showcasing your product interface.</CardDescription>
              </CardHeader>
              <CardContent className="space-y-3">
                <div className="flex gap-2">
                  <Input
                    value={screenshotInput}
                    onChange={(e) => setScreenshotInput(e.target.value)}
                    placeholder="https://cdn.yourproduct.com/screen-1.png"
                  />
                  <Button type="button" variant="outline" onClick={addScreenshot}>
                    <ImagePlus className="h-4 w-4" />
                    Add
                  </Button>
                </div>
                {screenshots.length > 0 && (
                  <ul className="space-y-2">
                    {screenshots.map((url, idx) => (
                      <li
                        key={idx}
                        className="flex items-center justify-between rounded-md border border-border bg-secondary/30 px-3 py-2 text-xs"
                      >
                        <span className="truncate">{url}</span>
                        <button
                          type="button"
                          onClick={() => setScreenshots((prev) => prev.filter((_, i) => i !== idx))}
                          className="ml-2 text-muted-foreground hover:text-destructive"
                        >
                          Remove
                        </button>
                      </li>
                    ))}
                  </ul>
                )}
              </CardContent>
            </Card>
          </div>

          {/* Launch Option Sidebar */}
          <div className="space-y-6 lg:col-span-4">
            <Card>
              <CardHeader>
                <CardTitle>Launch option</CardTitle>
                <CardDescription>Choose how your product enters the launch queue.</CardDescription>
              </CardHeader>
              <CardContent className="space-y-3">
                {LAUNCH_OPTIONS.map((opt) => (
                  <button
                    key={opt.value}
                    type="button"
                    onClick={() => setLaunchOption(opt.value)}
                    className={cn(
                      'w-full rounded-lg border p-3.5 text-left transition-colors',
                      launchOption === opt.value
                        ? 'border-indigo-400 bg-indigo-50/60'
                        : 'border-border bg-background hover:bg-secondary/40'
                    )}
                  >
                    <div className="flex items-center justify-between">
                      <span className="text-sm font-semibold text-navy-900">{opt.label}</span>
                      <Badge variant={launchOption === opt.value ? 'accent' : 'outline'}>
                        {opt.price}
                      </Badge>
                    </div>
                    <p className="mt-1 text-xs text-muted-foreground">{opt.description}</p>
                  </button>
                ))}

                <div className="space-y-1.5 pt-2">
                  <label className="text-sm font-medium">Target launch date</label>
                  <Input
                    type="date"
                    value={launchDate}
                    onChange={(e) => setLaunchDate(e.target.value)}
                    required
                  />
                </div>

                <Button type="submit" className="mt-4 w-full" size="lg" disabled={submitting}>
                  {submitting ? 'Submitting...' : (
                    <>
                      <Rocket className="h-4 w-4" />
                      Submit launch
                    </>
                  )}
                </Button>
                <p className="flex items-center justify-center gap-1 text-[11px] text-muted-foreground">
                  <Zap className="h-3 w-3" />
                  Stored via PHP 8.4 Slim REST API
                </p>
              </CardContent>
            </Card>
          </div>
        </form>
      ) : (
        <div className="mt-8 space-y-3">
          {managedProducts.map((product) => (
            <Card key={product.id}>
              <CardContent className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                  <div className="flex items-center gap-2">
                    <Link
                      to={`/products/${product.slug}`}
                      className="text-sm font-semibold text-navy-900 hover:text-indigo-700"
                    >
                      {product.name}
                    </Link>
                    <Badge variant="outline" className="capitalize">
                      {product.pricing_model.replace('_', ' ')}
                    </Badge>
                    {product.launch_option && (
                      <Badge variant="accent" className="capitalize">
                        {product.launch_option.replace(/_/g, ' ')}
                      </Badge>
                    )}
                  </div>
                  <p className="mt-1 text-xs text-muted-foreground">{product.tagline}</p>
                </div>
                <div className="flex items-center gap-2">
                  <Link to={`/products/${product.slug}`}>
                    <Button variant="outline" size="sm">
                      View
                    </Button>
                  </Link>
                  <Button
                    variant="ghost"
                    size="sm"
                    onClick={() => handleDelete(product.id)}
                  >
                    <Trash2 className="h-4 w-4 text-destructive" />
                  </Button>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}
