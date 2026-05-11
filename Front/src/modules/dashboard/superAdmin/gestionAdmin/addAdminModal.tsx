import { useEffect } from "react";
import { Modal, Form, Input, Select, Button, message, Typography } from "antd";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { getCohortListcompact } from "@/services/cohorte";
import { addAdministrator, editAdministrator } from "@/services/admin";
import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { useIntl } from "react-intl";

const { Option } = Select;
const { Title } = Typography;

interface Admin {
  id: number;
  firstname: string;
  lastname: string;
  email: string;
  cohorts: { id: number; name: string }[];
}

interface AddAdminModalProps {
  visible: boolean;
  onClose: () => void;
  adminToEdit?: Admin | null;
}


const AddAdminModal: React.FC<AddAdminModalProps> = ({
  visible,
  onClose,
  adminToEdit,
}) => {
  const [form] = Form.useForm();
  const queryClient = useQueryClient();
  const intl = useIntl();
  const { data: fetchedCohortes, isLoading } = useQuery({
    queryKey: ["cohortes", true],
    queryFn: () => getCohortListcompact(true,1,100,{isArchived: false}),
  });

  const { mutate: addEditAdmin, isPending } = useMutation({
    mutationFn: async (data: any) => {
      if (adminToEdit) {
        return editAdministrator(adminToEdit.id, data);
      } else {
        return addAdministrator(data);
      }
    },
    onSuccess: () => {
      message.success(
        intl.formatMessage({
          id: adminToEdit ? "admin.editSuccess" : "admin.createSuccess"
        })
      );
      queryClient.invalidateQueries({ queryKey: ["listadmin"] });
      queryClient.invalidateQueries({ queryKey: ["listusers"] });
      form.resetFields();
      onClose();
    },
    onError: (error: any) => {
      message.error(error.response.data.message);
    },
  });

  useEffect(() => {
    if (adminToEdit) {
      form.setFieldsValue({
        lastname: adminToEdit.lastname,
        firstname: adminToEdit.firstname,
        email: adminToEdit.email,
        cohortIds: adminToEdit.cohorts?.map((c) => c.id),
      });
    } else {
      form.resetFields();
    }
  }, [adminToEdit, form]);

  const onFinish = (values: any) => {
    addEditAdmin(values);
  };

  function handleclose() {
    form.resetFields();
    onClose();
  }

  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={visible}
      onCancel={handleclose}
      footer={null}
    >
      <Title level={2}>
        {adminToEdit ? intl.formatMessage({ id: 'adminList.modaladdedit.titleedit' }) : intl.formatMessage({ id: 'adminList.modaladdedit.titleadd' })}
      </Title>
      <Form requiredMark={customizeRequiredMark} form={form} layout="vertical" onFinish={onFinish}>
        <Form.Item
          name="lastname"
          label={intl.formatMessage({ id: 'adminList.modaladdedit.label.lastName' })}
          rules={[
            {
              required: true,
              message: intl.formatMessage({ id: 'adminList.modaladdedit.required.lastName' })
            },
            {
              pattern: /^[A-Za-zÀ-ÖØ-öø-ÿ\s-]+$/,
              message: intl.formatMessage({ id: "updateProfile.form.noSpecialChars" }),
            },
            {
              pattern: /^(?=.{2,50}$)(?=(?:.*[A-Za-zÀ-ÖØ-öø-ÿ]){2,}).*$/,
              message: intl.formatMessage({ id: "updateProfile.form.lastname.length" })
            }
          ]}
        >
          <Input placeholder={intl.formatMessage({ id: 'adminList.modaladdedit.placeholder.lastName' })} />
        </Form.Item>
        <Form.Item
          name="firstname"
          label={intl.formatMessage({ id: 'adminList.modaladdedit.label.firstName' })}
          rules={[
            {
              required: true,
              message: intl.formatMessage({ id: 'adminList.modaladdedit.required.firstName' })
            },
            {
              pattern: /^[A-Za-zÀ-ÖØ-öø-ÿ\s-]+$/,
              message: intl.formatMessage({
                id: 'updateProfile.form.noSpecialChars',
              }),
            },
            {
              pattern: /^(?=.{2,50}$)(?=(?:.*[A-Za-zÀ-ÖØ-öø-ÿ]){2,}).*$/,
              message: intl.formatMessage({ id: "updateProfile.form.firstname.length" }),
            }
          ]}
        >
          <Input placeholder={intl.formatMessage({ id: 'adminList.modaladdedit.placeholder.firstName' })} />
        </Form.Item>
        <Form.Item name="email" label={intl.formatMessage({ id: 'adminList.modaladdedit.label.email' })}
          rules={[
            {
              required: true,
              message: intl.formatMessage({ id: 'adminList.modaladdedit.required.email' }),
            },
            {
              type: 'email',
              message: intl.formatMessage({ id: 'adminList.modaladdedit.invalid.email' }),
            }
          ]}
        >
          <Input placeholder={intl.formatMessage({ id: 'adminList.modaladdedit.placeholder.email' })} />
        </Form.Item>
        <Form.Item name="cohortIds" label={intl.formatMessage({ id: 'adminList.modaladdedit.label.cohorts' })}>
          <Select
            mode="multiple"
            placeholder={intl.formatMessage({ id: 'adminList.modaladdedit.placeholder.cohorts' })}
            optionLabelProp="label"
            loading={isLoading}
            disabled={isLoading}
            optionFilterProp="children"
          >
            {fetchedCohortes?.map((c: any) => (
              <Option key={c.id} value={c.id} label={c.name}>
                {c.name}
              </Option>
            ))}
          </Select>
        </Form.Item>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button onClick={handleclose}>
            {intl.formatMessage({ id: "common.cancel" })}
          </Button>

          <Button
            type="primary"
            className="standard-button"
            loading={isPending}
            onClick={form.submit}
          >
            {intl.formatMessage({ id: adminToEdit ? "common.edit" : "common.add" })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AddAdminModal;
