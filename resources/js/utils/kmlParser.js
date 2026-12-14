import JSZip from 'jszip';
import { kml } from '@tmcw/togeojson';

/**
 * Fetch and parse a KML or KMZ layer into a GeoJSON FeatureCollection with bounding box.
 */
export async function fetchAndParseLayer(layer) {
    const response = await fetch(`/layers/${layer.id}/file`);
    if (!response.ok) {
        throw new Error(`Falha ao carregar arquivo (${response.status})`);
    }

    let kmlText = '';

    if (layer.file_type === 'kmz') {
        const buffer = await response.arrayBuffer();
        const zip = await JSZip.loadAsync(buffer);
        const kmlFile = zip.file(/^doc\.kml$/i)[0] || zip.file(/\.kml$/i)[0];

        if (!kmlFile) {
            throw new Error('Nenhum arquivo .kml encontrado dentro do KMZ.');
        }

        kmlText = await kmlFile.async('string');
    } else {
        kmlText = await response.text();
    }

    const parser = new DOMParser();
    const xmlDoc = parser.parseFromString(kmlText, 'text/xml');
    const parseError = xmlDoc.querySelector('parsererror');
    if (parseError) {
        throw new Error('Arquivo KML inválido ou malformado.');
    }

    const geojson = kml(xmlDoc);
    const features = (geojson.features || []).map((feature, index) => ({
        ...feature,
        id: feature.id ?? `${layer.id}-${index}`,
        properties: {
            ...feature.properties,
            __layerId: layer.id,
            __layerName: layer.name,
            __layerColor: layer.color || '#10b981',
        },
    }));

    const collection = {
        type: 'FeatureCollection',
        features,
    };

    return {
        geojson: collection,
        bbox: computeGeoJsonBbox(collection),
    };
}

/**
 * Compute [minLng, minLat, maxLng, maxLat] for a GeoJSON object.
 */
export function computeGeoJsonBbox(geojson) {
    let minLng = Infinity;
    let minLat = Infinity;
    let maxLng = -Infinity;
    let maxLat = -Infinity;

    function visitCoords(coords) {
        if (!Array.isArray(coords) || coords.length === 0) {
            return;
        }

        if (typeof coords[0] === 'number' && typeof coords[1] === 'number') {
            const [lng, lat] = coords;
            if (Number.isFinite(lng) && Number.isFinite(lat)) {
                if (lng < minLng) minLng = lng;
                if (lat < minLat) minLat = lat;
                if (lng > maxLng) maxLng = lng;
                if (lat > maxLat) maxLat = lat;
            }
            return;
        }

        for (const item of coords) {
            visitCoords(item);
        }
    }

    function visitGeometry(geometry) {
        if (!geometry) return;
        if (geometry.type === 'GeometryCollection') {
            for (const g of geometry.geometries || []) {
                visitGeometry(g);
            }
            return;
        }
        visitCoords(geometry.coordinates);
    }

    if (geojson.type === 'FeatureCollection') {
        for (const feature of geojson.features || []) {
            visitGeometry(feature.geometry);
        }
    } else if (geojson.type === 'Feature') {
        visitGeometry(geojson.geometry);
    } else {
        visitGeometry(geojson);
    }

    if (!Number.isFinite(minLng)) {
        return null;
    }

    return [minLng, minLat, maxLng, maxLat];
}
