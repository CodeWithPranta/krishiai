import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api } from '../lib/api'
import { Field, Select } from './ui'

const EMPTY = { divisionId: '', districtId: '', upazilaId: '', unionId: '' }
const NO_LIST = { parent: null, items: [] }

/**
 * Fetch the children of a location tier and tag them with the parent id.
 *
 * Tagging lets the caller derive the visible list during render, so a stale
 * list is never shown and nothing has to be reset inside an effect.
 */
function useLocationChildren(parentId, url, paramName) {
  const [state, setState] = useState(NO_LIST)

  const parentIdKey = parentId ? String(parentId) : null

  useEffect(() => {
    if (!parentIdKey) {
      return undefined
    }

    const controller = new AbortController()

    api
      .get(url, { params: { [paramName]: parentIdKey }, signal: controller.signal })
      .then(({ data }) =>
        setState({ parent: parentIdKey, items: data.data ?? [] }),
      )
      .catch(() => {})

    return () => controller.abort()
  }, [parentIdKey, paramName, url])

  const isCurrent = state.parent === parentIdKey

  return {
    items: isCurrent ? state.items : [],
    loading: Boolean(parentIdKey) && !isCurrent,
  }
}

/**
 * Cascading Division → Zila → Upazila → Union selector.
 *
 * Villages are free text and handled by the caller because Bangladesh's
 * administrative hierarchy officially stops at the union tier.
 */
export default function LocationPicker({ value = EMPTY, onChange, idPrefix = 'loc' }) {
  const { t } = useTranslation()
  const [divisions, setDivisions] = useState([])

  const districts = useLocationChildren(value.divisionId, '/locations/districts', 'division_id')
  const upazilas = useLocationChildren(value.districtId, '/locations/upazilas', 'district_id')
  const unions = useLocationChildren(value.upazilaId, '/locations/unions', 'upazila_id')

  useEffect(() => {
    const controller = new AbortController()

    api
      .get('/locations/divisions', { signal: controller.signal })
      .then(({ data }) => setDivisions(data.data ?? []))
      .catch(() => {})

    return () => controller.abort()
  }, [])

  return (
    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
      <Field label={t('marketplace.division')} htmlFor={`${idPrefix}-division`}>
        <Select
          id={`${idPrefix}-division`}
          value={value.divisionId ?? ''}
          onChange={(event) =>
            onChange({
              ...EMPTY,
              divisionId: event.target.value,
            })
          }
        >
          <option value="">{t('common.all')}</option>
          {divisions.map((division) => (
            <option key={division.id} value={division.id}>
              {division.name_bn} / {division.name_en}
            </option>
          ))}
        </Select>
      </Field>

      <Field label={t('marketplace.district')} htmlFor={`${idPrefix}-district`}>
        <Select
          id={`${idPrefix}-district`}
          value={value.districtId ?? ''}
          disabled={!value.divisionId}
          onChange={(event) =>
            onChange({
              ...value,
              districtId: event.target.value,
              upazilaId: '',
              unionId: '',
            })
          }
        >
          <option value="">
            {districts.loading ? t('common.loading') : t('common.all')}
          </option>
          {districts.items.map((district) => (
            <option key={district.id} value={district.id}>
              {district.name_bn} / {district.name_en}
            </option>
          ))}
        </Select>
      </Field>

      <Field label={t('marketplace.upazila')} htmlFor={`${idPrefix}-upazila`}>
        <Select
          id={`${idPrefix}-upazila`}
          value={value.upazilaId ?? ''}
          disabled={!value.districtId}
          onChange={(event) =>
            onChange({
              ...value,
              upazilaId: event.target.value,
              unionId: '',
            })
          }
        >
          <option value="">
            {upazilas.loading ? t('common.loading') : t('common.all')}
          </option>
          {upazilas.items.map((upazila) => (
            <option key={upazila.id} value={upazila.id}>
              {upazila.name_bn} / {upazila.name_en}
            </option>
          ))}
        </Select>
      </Field>

      <Field label={t('marketplace.union')} htmlFor={`${idPrefix}-union`}>
        <Select
          id={`${idPrefix}-union`}
          value={value.unionId ?? ''}
          disabled={!value.upazilaId}
          onChange={(event) =>
            onChange({ ...value, unionId: event.target.value })
          }
        >
          <option value="">
            {unions.loading ? t('common.loading') : t('common.all')}
          </option>
          {unions.items.map((union) => (
            <option key={union.id} value={union.id}>
              {union.name_bn} / {union.name_en}
            </option>
          ))}
        </Select>
      </Field>
    </div>
  )
}
