import template from './micha-ai-description.html.twig';

const { Component } = Shopware;

Component.register('micha-ai-description', {
    template,

    data() {
        return {
            showModal: false,
            isLoading: false,
            mode: 'auto',
            provider: 'claude',
            language: 'de',
            tone: 'professional',
            additionalContext: '',
            generatedDescription: null,
            errorMessage: null,
        };
    },

    computed: {
        product() {
            // SW6.7 uses Shopware.Store (Pinia); fall back to Shopware.State for older versions
            const store = Shopware.Store?.get('swProductDetail') ?? Shopware.State?.get('swProductDetail');
            return store?.product ?? null;
        },

        productName() {
            return this.product?.name ?? '';
        },

        shortDescription() {
            return this.product?.metaDescription ?? '';
        },

        categories() {
            if (!this.product?.categories) {
                return [];
            }
            return this.product.categories.reduce((acc, cat) => {
                const name = cat?.translated?.name ?? cat?.name;
                if (name) {
                    acc.push(name);
                }
                return acc;
            }, []);
        },

        hasGeneratedDescription() {
            return typeof this.generatedDescription === 'string' && this.generatedDescription.length > 0;
        },

        canGenerate() {
            return this.productName.length > 0 && !this.isLoading;
        },
    },

    methods: {
        openModal() {
            this.showModal = true;
            this.generatedDescription = null;
            this.errorMessage = null;
            this.additionalContext = '';
        },

        closeModal() {
            this.showModal = false;
            this.isLoading = false;
        },

        async generateDescription() {
            if (!this.canGenerate) {
                return;
            }

            this.isLoading = true;
            this.errorMessage = null;
            this.generatedDescription = null;

            const payload = {
                provider:          this.provider,
                productName:       this.productName,
                shortDescription:  this.mode === 'auto' ? this.shortDescription : '',
                categories:        this.mode === 'auto' ? this.categories : [],
                additionalContext: this.additionalContext,
                language:          this.language,
                tone:              this.tone,
            };

            try {
                const httpClient = Shopware.Application.getContainer('init').httpClient;
                const response = await httpClient.post('micha-ai/generate-description', payload);
                const { data } = response;

                if (data.success) {
                    this.generatedDescription = data.description;
                } else {
                    this.errorMessage = data.error ?? 'Unbekannter Fehler beim Generieren.';
                }
            } catch (error) {
                const serverMessage = error?.response?.data?.error;
                this.errorMessage = serverMessage ?? `Netzwerkfehler: ${error.message}`;
            } finally {
                this.isLoading = false;
            }
        },

        applyDescription() {
            if (!this.product || !this.hasGeneratedDescription) {
                return;
            }

            this.product.description = this.generatedDescription;
            this.closeModal();

            Shopware.State.dispatch('notification/createNotification', {
                type:      'success',
                title:     'Beschreibung übernommen',
                message:   'Die KI-Beschreibung wurde ins Beschreibungsfeld übertragen.',
                autoClose: true,
            });
        },
    },
});
