import { Head, usePage } from '@inertiajs/react';
import { BriefcaseBusiness, Mail, Phone } from 'lucide-react';
import ServiceCard from '@/Components/Cards/ServiceCard';
import Button from '@/Components/Common/Button';
import Container from '@/Components/Common/Container';
import PageHeader from '@/Components/Common/PageHeader';
import SectionHeader from '@/Components/Common/SectionHeader';
import CallToAction from '@/Components/Home/CallToAction';
import FeatureHighlights from '@/Components/Home/FeatureHighlights';
import FrontendLayout from '@/Layouts/FrontendLayout';

/**
 * Every published service from Admin → Services. Each card has an anchor (its slug),
 * so menu links like /services#hotel-booking open the page at that service.
 */
export default function Services({ services, highlights }) {
    const { site } = usePage().props;
    const tel = site.phone.replace(/[^+\d]/g, '');

    return (
        <>
            <Head title="Our Services" />

            <PageHeader
                title="Our Services"
                description="Everything you need for a smooth and memorable journey, handled by one friendly team."
                breadcrumbs={[{ label: 'Services' }]}
            />

            <section className="relative -mt-16 pb-14 lg:-mt-20 lg:pb-16">
                <Container>
                    {services.length === 0 ? (
                        <div className="flex flex-col items-center rounded-2xl bg-white px-6 py-16 text-center shadow-card ring-1 ring-black/5">
                            <span className="grid size-14 place-items-center rounded-full bg-brand-50 text-brand-600">
                                <BriefcaseBusiness className="size-7" />
                            </span>
                            <h2 className="mt-4 text-lg font-semibold text-ink">Our services are coming soon</h2>
                            <p className="mt-1 max-w-sm text-sm text-gray-500">
                                In the meantime, call or message us and we'll help you plan your trip.
                            </p>
                        </div>
                    ) : (
                        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {services.map((service) => (
                                <ServiceCard
                                    key={service.id}
                                    id={service.slug}
                                    service={service}
                                    className="scroll-mt-28 bg-white shadow-card target:border-brand-400 target:ring-2 target:ring-brand-200"
                                />
                            ))}
                        </div>
                    )}
                </Container>
            </section>

            {highlights.length > 0 && (
                <section className="bg-brand-50/60 py-12 lg:py-14">
                    <Container>
                        <SectionHeader
                            align="center"
                            tag="Why Choose Us"
                            title="Travel With Confidence"
                            description="Fair prices, safe booking and real people ready to help, before and during your trip."
                        />
                    </Container>
                    <FeatureHighlights items={highlights} />
                </section>
            )}

            <section className="py-12 lg:py-14">
                <Container>
                    <div className="flex flex-col items-start gap-6 rounded-2xl bg-white p-6 shadow-card ring-1 ring-black/5 sm:p-8 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h2 className="font-display text-xl font-bold text-ink sm:text-2xl">Not sure which service you need?</h2>
                            <p className="mt-1.5 max-w-xl text-sm leading-relaxed text-gray-600">
                                Tell us where and when you want to go. Our travel experts will suggest the right package, hotel,
                                transport or visa support for you.
                            </p>
                        </div>
                        <div className="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                            <Button href={`tel:${tel}`} size="lg" rounded="full">
                                <Phone className="size-4" /> Call {site.phone}
                            </Button>
                            <Button href="/contact" variant="white" size="lg" rounded="full" className="ring-1 ring-gray-200">
                                <Mail className="size-4" /> Send a message
                            </Button>
                        </div>
                    </div>
                </Container>
            </section>

            <CallToAction
                title="Ready for Your Next Adventure?"
                description="Browse our tour packages and book your dream trip today."
                button_label="Explore Packages"
                button_url="/packages"
            />
        </>
    );
}

Services.layout = (page) => <FrontendLayout>{page}</FrontendLayout>;
