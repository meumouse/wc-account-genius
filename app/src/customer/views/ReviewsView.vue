<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgRating from '@/shared/ui/AgRating.vue';
import AgRatingInput from '@/shared/ui/AgRatingInput.vue';
import AgTabs from '@/shared/ui/AgTabs.vue';
import AgTextarea from '@/shared/ui/AgTextarea.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { ApiError, type FieldErrors } from '@/shared/api/client';
import { useResource } from '@/shared/composables/useResource';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';
import type { PendingReview, ReviewsConfig, ReviewsData } from '../types';

/**
 * Review requests (Reviews module): the products of the orders that reached the statuses the store
 * chose, waiting for a review ("To review"), and the reviews the customer wrote ("My reviews").
 * Reviewing opens a dialog with the stars and the text; the review goes to WooCommerce, which may
 * hold it for the store's approval.
 */
const MAX_LENGTH = 5000;

const session = useSession();
const toasts = useToasts();
const { data, loading, error, reload } = useResource(() => customerApi.reviews());
const tab = ref<'pending' | 'reviews'>('pending');
const form = ref<HTMLFormElement | null>(null);

const pending = computed(() => data.value?.pending ?? []);
const reviews = computed(() => data.value?.reviews ?? []);
const rating = computed(() => data.value?.rating ?? { enabled: true, required: true });

const tabs = computed(() => [
  { value: 'pending', label: __('To review'), badge: pending.value.length || undefined },
  { value: 'reviews', label: __('My reviews') },
]);

/** Nothing left to review but reviews written: open on them. */
watch(data, (value, previous) => {
  if (!previous && value && value.pending.length === 0 && value.reviews.length > 0) {
    tab.value = 'reviews';
  }
});

/** New data from the API: the tab counter and the dashboard notice follow it. */
function apply(next: ReviewsData): void {
  data.value = next;
  session.setCounts({ reviews: next.pending.length });

  const config = session.boot.modules.reviews as unknown as ReviewsConfig | undefined;

  if (config) {
    config.pending = config.dashboard_notice ? next.pending.length : 0;
  }
}

/** Second line of a product to review: the order and when it reached the status. */
function origin(item: PendingReview): string {
  const order = sprintf(__('Order #%s'), item.order.number);

  return item.date ? `${order} · ${item.date.formatted}` : order;
}

const editing = ref<PendingReview | null>(null);
const open = ref(false);
const stars = ref(0);
const content = ref('');
const errors = ref<FieldErrors>({});
const saving = ref(false);

/** A field the customer changes loses its error. */
watch(stars, () => delete errors.value.rating);
watch(content, () => delete errors.value.content);

function startReview(item: PendingReview): void {
  editing.value = item;
  stars.value = 0;
  content.value = '';
  errors.value = {};
  open.value = true;
}

async function submit(): Promise<void> {
  if (!editing.value || saving.value) {
    return;
  }

  const local: FieldErrors = {};

  if (rating.value.enabled && rating.value.required && stars.value === 0) {
    local.rating = __('Choose a rating from 1 to 5 stars.');
  }

  if (!content.value.trim()) {
    local.content = __('Write a few words about the product.');
  }

  errors.value = local;

  if (Object.keys(local).length) {
    void focusFirstInvalid(form.value);

    return;
  }

  saving.value = true;

  try {
    const next = await customerApi.createReview(editing.value.product_id, rating.value.enabled ? stars.value : 0, content.value.trim());

    apply(next);
    open.value = false;
    toasts.success(next.created?.status === 'pending' ? __('Thank you! Your review will show on the product once the store approves it.') : __('Thank you! Your review is on the product page.'));
  } catch (reason) {
    if (reason instanceof ApiError && Object.keys(reason.fields).length) {
      errors.value = reason.fields;
      void focusFirstInvalid(form.value);
    } else {
      toasts.error(reason instanceof Error ? reason.message : String(reason));
    }
  } finally {
    saving.value = false;
  }
}

const skipping = ref(0);

async function skip(item: PendingReview): Promise<void> {
  skipping.value = item.product_id;

  try {
    apply(await customerApi.skipReview(item.product_id));
    toasts.info(sprintf(__('We won’t ask about %s again.'), item.name));
  } catch (reason) {
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    skipping.value = 0;
  }
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="reviews">
    <AgPageHeader :title="__('Reviews')" :description="__('Tell us how your purchases went and follow the reviews you wrote.')" />

    <ViewState :loading="loading" :error="error" :lines="2" @retry="reload">
      <div class="ag:flex ag:flex-col ag:gap-4">
        <div><AgTabs v-model="tab" :tabs="tabs" variant="pills" :label="__('Reviews')" /></div>

        <template v-if="tab === 'pending'">
          <AgCard v-if="pending.length === 0">
            <AgEmptyState icon="star" :title="__('Nothing to review right now')" :description="__('Products from your orders show up here when they are ready to review.')">
              <AgButton :href="session.boot.urls.shop" size="sm">{{ __('Browse products') }}</AgButton>
            </AgEmptyState>
          </AgCard>

          <AgCard v-for="item in pending" :key="item.product_id" data-ag-component="review-request">
            <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-4">
              <span class="ag:flex ag:size-16 ag:shrink-0 ag:items-center ag:justify-center ag:overflow-hidden ag:rounded-control ag:border ag:border-border ag:bg-surface-muted">
                <img v-if="item.image" :src="item.image" :alt="item.name" loading="lazy" width="64" height="64" class="ag:size-full ag:object-cover" />
                <AgIcon v-else icon="package" :size="24" class="ag:text-muted" />
              </span>
              <div class="ag:flex ag:min-w-0 ag:flex-1 ag:basis-48 ag:flex-col ag:gap-1">
                <AgLink v-if="item.url" :href="item.url" class="ag:font-medium ag:text-text">{{ item.name }}</AgLink>
                <span v-else class="ag:font-medium ag:text-text">{{ item.name }}</span>
                <span class="ag:text-xs ag:text-muted">{{ origin(item) }}</span>
              </div>
              <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
                <AgButton variant="ghost" size="sm" :loading="skipping === item.product_id" data-ag-action="review-skip" @click="skip(item)">{{ __('Not now') }}</AgButton>
                <AgButton icon="star" size="sm" data-ag-action="review-start" @click="startReview(item)">{{ __('Review') }}</AgButton>
              </div>
            </div>
          </AgCard>
        </template>

        <template v-else>
          <AgCard v-if="reviews.length === 0">
            <AgEmptyState icon="message" :title="__('No reviews yet')" :description="__('Reviews you write about your purchases appear here.')" />
          </AgCard>

          <AgCard v-for="review in reviews" :key="review.id" data-ag-component="review-card">
            <div class="ag:flex ag:items-start ag:gap-4">
              <span class="ag:flex ag:size-14 ag:shrink-0 ag:items-center ag:justify-center ag:overflow-hidden ag:rounded-control ag:border ag:border-border ag:bg-surface-muted">
                <img v-if="review.product.image" :src="review.product.image" :alt="review.product.name" loading="lazy" width="56" height="56" class="ag:size-full ag:object-cover" />
                <AgIcon v-else icon="package" :size="22" class="ag:text-muted" />
              </span>
              <div class="ag:flex ag:min-w-0 ag:flex-1 ag:flex-col ag:gap-2">
                <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-2">
                  <AgLink v-if="review.product.url" :href="review.product.url" class="ag:font-medium ag:text-text">{{ review.product.name }}</AgLink>
                  <span v-else class="ag:font-medium ag:text-text">{{ review.product.name }}</span>
                  <AgBadge v-if="review.status === 'pending'" tone="warning" icon="clock">{{ __('Awaiting approval') }}</AgBadge>
                </div>
                <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-x-3 ag:gap-y-1 ag:text-xs ag:text-muted">
                  <AgRating v-if="review.rating" :value="review.rating" />
                  <span v-if="review.date">{{ review.date.formatted }}</span>
                  <span v-if="review.verified" class="ag:inline-flex ag:items-center ag:gap-1"><AgIcon icon="check-circle" :size="14" />{{ __('Verified owner') }}</span>
                </div>
                <p class="ag:whitespace-pre-line ag:text-sm ag:text-text">{{ review.content }}</p>
                <div v-if="review.reply" class="ag:rounded-control ag:bg-surface-muted ag:p-3">
                  <p class="ag:text-xs ag:font-medium ag:text-text">{{ sprintf(__('Reply from %s'), review.reply.author) }}</p>
                  <p class="ag:mt-1 ag:whitespace-pre-line ag:text-sm ag:text-muted">{{ review.reply.content }}</p>
                </div>
              </div>
            </div>
          </AgCard>
        </template>
      </div>
    </ViewState>

    <AgModal v-model:open="open" :title="__('Review product')" :description="editing?.name ?? ''">
      <form ref="form" class="ag:flex ag:flex-col ag:gap-5" novalidate @submit.prevent="submit">
        <AgFormField v-if="rating.enabled" :label="__('Your rating')" :error="errors.rating" :required="rating.required" group>
          <AgRatingInput v-model="stars" :disabled="saving" />
        </AgFormField>
        <AgFormField :label="__('Your review')" :error="errors.content" :hint="sprintf(__('%1$d of %2$d characters'), content.length, MAX_LENGTH)" required>
          <AgTextarea v-model="content" :rows="5" :maxlength="MAX_LENGTH" :disabled="saving" :placeholder="__('What did you like? How are the quality, the size and the finish?')" />
        </AgFormField>
      </form>
      <template #footer>
        <AgButton variant="ghost" :disabled="saving" @click="open = false">{{ __('Cancel') }}</AgButton>
        <AgButton icon="star" :loading="saving" data-ag-action="review-submit" @click="submit">{{ __('Publish review') }}</AgButton>
      </template>
    </AgModal>
  </div>
</template>
