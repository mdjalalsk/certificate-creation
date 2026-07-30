import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 42" xmlns="http://www.w3.org/2000/svg">
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M20 0L36 9.2376V29.7624L20 39L4 29.7624V9.2376L20 0ZM33.5 10.681L20 2.88675L6.5 10.681V28.319L20 36.1132L33.5 28.319V10.681ZM20 6.9282L28.5 11.8365V21.6531L20 26.5613L11.5 21.6531V11.8365L20 6.9282ZM14 13.2801L20 9.81607L26 13.2801V18.2361L20 21.7001L14 18.2361V13.2801ZM20 12.7018L16.5 14.7226V16.7936L20 18.8144L23.5 16.7936V14.7226L20 12.7018Z"
            />
        </svg>
    );
}
