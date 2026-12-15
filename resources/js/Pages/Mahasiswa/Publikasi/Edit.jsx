import PublicationForm from './PublicationForm';

export default function Edit({ publikasi, ...options }) {
    return <PublicationForm {...options} publikasi={publikasi} />;
}
